<?php

use Theater\Besetzung\EinzelabdeckungAbgelehnt;
use Theater\Besetzung\EinzelabdeckungHandler;
use Theater\Besetzung\LegacyEinzelabdeckungSpeicher;

require __DIR__ . '/http.php';
require __DIR__ . '/db.php';
require __DIR__ . '/view.php';
require __DIR__ . '/dispo.php';
require __DIR__ . '/mvc.php';
require __DIR__ . '/einzelabdeckung.php';
require __DIR__ . '/einzelabdeckung-legacy.php';
require __DIR__ . '/casting.php';
require __DIR__ . '/modern.php';

function dispatch(Request $request): Response
{
    $path = $request->path();
    $method = $request->method();
    $paths = array('/', '/brett', '/disposition', '/besetzung', '/raumplan', '/aenderungen');
    if (!in_array($path,$paths,true)) {
        return new Response('Seite nicht gefunden.', 404);
    }
    if ($method != 'GET' && ($method != 'POST' || !in_array($path,array('/disposition','/besetzung'),true))) {
        return new Response('Methode nicht erlaubt.',405,array('Allow'=>in_array($path,array('/disposition','/besetzung'),true) ? 'GET, POST' : 'GET'));
    }
    if ($path == '/') return Response::redirect('/brett');

    $day = kalender(val($request->query(),'day'));
    $id = (int) val($request->query(),'id');
    if ($path == '/brett') {
        ob_start();
        require __DIR__ . '/brett.php';
        return new Response(seite('Schwarzes Brett',ob_get_clean(),$day));
    }
    $d = theaterDb();
    if ($path == '/raumplan') {
        return (new RaumplanController(new RaumplanService($d)))($request);
    }
    if ($path == '/aenderungen') {
        return (new AenderungsController(new AenderungsService($d)))($request);
    }

    $sessions = theaterFile() . '.sessions';
    if (!is_dir($sessions) && !mkdir($sessions, 0700, true) && !is_dir($sessions)) {
        throw new RuntimeException('Sitzungsverzeichnis konnte nicht angelegt werden.');
    }
    session_save_path($sessions);
    session_start(array('use_strict_mode'=>1,'use_only_cookies'=>1,'cookie_httponly'=>1,'cookie_samesite'=>'Strict'));
    $token = val($_SESSION, 'token');
    if ($token === '') {
        $token = bin2hex(random_bytes(24));
        $_SESSION['token'] = $token;
    }

    $controller = $path == '/disposition'
        ? new DispositionController($d)
        : new BesetzungController($d, new EinzelabdeckungHandler(new LegacyEinzelabdeckungSpeicher($d)));
    $show = $path == '/disposition' ? 'listeAction' : 'indexAction';
    if ($method == 'GET') return new Response($controller->$show($day,$id));

    $form = $request->form();
    if (!hash_equals($token,val($form,'token'))) return new Response('Formular erneut öffnen und absenden.',403);
    $op = val($form,'op');
    $istEinzelabdeckung = $controller instanceof BesetzungController && $op === 'abdeckung';
    if ($controller instanceof DispositionController) {
        $actions = [
            'buchen' => [$controller, 'terminAction'],
            'speichern' => [$controller, 'terminAction'],
            'absagen' => [$controller, 'terminAction'],
            'wieder' => [$controller, 'terminAction'],
            'einsatz' => [$controller, 'aufrufAction'],
            'aufnahme' => [$controller, 'aufrufAction'],
            'nachbestellen' => [$controller, 'aufrufAction'],
            'gruppen_ausnahme' => [$controller, 'aufrufAction'],
            'aushang' => [$controller, 'tagAction'],
            'zusatz' => [$controller, 'tagAction'],
            'gast' => [$controller, 'tagAction'],
            'mitglied' => [$controller, 'tagAction'],
        ];
    } else {
        $actions = ['uebernehmen' => [$controller, 'wechselAction'], 'aufheben' => [$controller, 'wechselAction']];
    }
    $aktion = $actions[$op] ?? null;
    $returnDay = kalender(val($form,'return_day'));
    try {
        if ($istEinzelabdeckung) {
            $id = $controller->einzelabdeckungAction($form);
        } elseif ($aktion !== null) {
            $id = schreibe($d, static function () use ($aktion, $form): int {
                return $aktion($form);
            });
        } else {
            return new Response('Unbekannter Vorgang.',400);
        }
    } catch (DispoFehler | EinzelabdeckungAbgelehnt $e) {
        return new Response($controller->$show($returnDay,(int) val($form,'id'),$e->getMessage()),422);
    }
    if ($path == '/disposition' && $id) $returnDay = termin($d,$id)['day'];
    return Response::redirect(linkTo($path,$returnDay,$id));
}

$request = new Request(val($_SERVER, 'REQUEST_URI', '/'), val($_SERVER, 'REQUEST_METHOD', 'GET'), $_GET, $_POST);
$buffer = ob_get_level();
try {
    dispatch($request)->send();
} catch (Throwable $e) {
    while (ob_get_level() > $buffer) ob_end_clean();
    error_log((string) $e);
    (new Response('Die Anwendung konnte diese Anfrage nicht verarbeiten.',500))->send();
}
