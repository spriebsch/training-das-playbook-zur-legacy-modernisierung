<?php

require __DIR__ . '/http.php';
require __DIR__ . '/db.php';
require __DIR__ . '/view.php';
require __DIR__ . '/dispo.php';
require __DIR__ . '/mvc.php';
require __DIR__ . '/casting.php';
require __DIR__ . '/modern.php';

function dispatch(Request $request)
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
    if (!isset($_SESSION['token'])) $_SESSION['token'] = bin2hex(random_bytes(24));

    $controller = $path == '/disposition' ? new DispositionController($d) : new BesetzungController($d);
    $show = $path == '/disposition' ? 'listeAction' : 'indexAction';
    if ($method == 'GET') return new Response($controller->$show($day,$id));

    $form = $request->form();
    if (!hash_equals($_SESSION['token'],val($form,'token'))) return new Response('Formular erneut öffnen und absenden.',403);
    $op = val($form,'op');
    $actions = $path == '/disposition' ? array(
        'buchen'=>'terminAction','speichern'=>'terminAction','absagen'=>'terminAction','wieder'=>'terminAction',
        'einsatz'=>'aufrufAction','aufnahme'=>'aufrufAction','nachbestellen'=>'aufrufAction','gruppen_ausnahme'=>'aufrufAction',
        'aushang'=>'tagAction','zusatz'=>'tagAction','gast'=>'tagAction','mitglied'=>'tagAction',
    ) : array('abdeckung'=>'wechselAction','uebernehmen'=>'wechselAction','aufheben'=>'wechselAction');
    if (!isset($actions[$op])) return new Response('Unbekannter Vorgang.',400);
    $action = $actions[$op];
    $returnDay = kalender(val($form,'return_day'));
    try {
        $id = schreibe($d, function () use ($controller,$action,$form) {
            return $controller->$action($form);
        });
    } catch (DispoFehler $e) {
        return new Response($controller->$show($returnDay,(int) val($form,'id'),$e->getMessage()),422);
    }
    if ($path == '/disposition' && $id) $returnDay = termin($d,$id)['day'];
    return Response::redirect(linkTo($path,$returnDay,$id));
}

$request = new Request($_SERVER['REQUEST_URI'] ?? '/', $_SERVER['REQUEST_METHOD'] ?? 'GET', $_GET, $_POST);
$buffer = ob_get_level();
try {
    dispatch($request)->send();
} catch (Throwable $e) {
    while (ob_get_level() > $buffer) ob_end_clean();
    error_log((string) $e);
    (new Response('Die Anwendung konnte diese Anfrage nicht verarbeiten.',500))->send();
}
