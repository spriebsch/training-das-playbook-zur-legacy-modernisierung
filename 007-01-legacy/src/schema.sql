CREATE TABLE room (
    id INTEGER PRIMARY KEY,
    name TEXT NOT NULL,
    building INTEGER NOT NULL,
    public_passage INTEGER NOT NULL DEFAULT 0,
    floor_ok INTEGER NOT NULL DEFAULT 0,
    studio INTEGER NOT NULL DEFAULT 0
);
CREATE TABLE admission (day TEXT PRIMARY KEY, start TEXT NOT NULL, end TEXT NOT NULL);
CREATE TABLE production (id INTEGER PRIMARY KEY, name TEXT NOT NULL, language TEXT NOT NULL);
CREATE TABLE person (
    id INTEGER PRIMARY KEY,
    name TEXT NOT NULL,
    guest INTEGER NOT NULL DEFAULT 0
);
CREATE TABLE role (
    id INTEGER PRIMARY KEY,
    production INTEGER NOT NULL REFERENCES production(id),
    name TEXT NOT NULL,
    tag TEXT NOT NULL DEFAULT '',
    active INTEGER REFERENCES person(id),
    alternate INTEGER REFERENCES person(id)
);
CREATE TABLE qual (
    role INTEGER NOT NULL REFERENCES role(id),
    person INTEGER NOT NULL REFERENCES person(id),
    lang TEXT NOT NULL,
    mask INTEGER NOT NULL DEFAULT 0,
    PRIMARY KEY (role, person, lang)
);
CREATE TABLE member (
    troupe INTEGER NOT NULL,
    person INTEGER NOT NULL REFERENCES person(id),
    PRIMARY KEY (troupe, person)
);
CREATE TABLE rehearsal (
    id INTEGER PRIMARY KEY,
    title TEXT NOT NULL,
    production INTEGER NOT NULL REFERENCES production(id),
    day TEXT NOT NULL,
    start TEXT NOT NULL,
    end TEXT NOT NULL,
    room INTEGER NOT NULL REFERENCES room(id),
    status TEXT NOT NULL DEFAULT 'V' CHECK(status IN ('V','B','X')),
    kind TEXT NOT NULL DEFAULT 'L' CHECK(kind IN ('L','R','T','F')),
    setup TEXT NOT NULL DEFAULT '',
    fog INTEGER NOT NULL DEFAULT 0,
    language TEXT NOT NULL DEFAULT '',
    order_fixed INTEGER NOT NULL DEFAULT 1,
    cues INTEGER NOT NULL DEFAULT 0,
    insp INTEGER REFERENCES person(id),
    barefoot INTEGER NOT NULL DEFAULT 0,
    stunt INTEGER NOT NULL DEFAULT 0,
    full_run INTEGER NOT NULL DEFAULT 0,
    stunt_coord INTEGER REFERENCES person(id),
    photo_original INTEGER REFERENCES prop(id),
    approved INTEGER NOT NULL DEFAULT 0,
    previous_status TEXT
);
CREATE INDEX rehearsal_day ON rehearsal(day, status);
CREATE TABLE prop (id INTEGER PRIMARY KEY, name TEXT NOT NULL);
CREATE TABLE slot (
    id INTEGER PRIMARY KEY,
    rehearsal INTEGER NOT NULL REFERENCES rehearsal(id),
    scene TEXT NOT NULL DEFAULT '',
    role INTEGER REFERENCES role(id),
    person INTEGER REFERENCES person(id),
    troupe INTEGER,
    a INTEGER,
    b INTEGER,
    costume INTEGER NOT NULL DEFAULT 0,
    recorded INTEGER NOT NULL DEFAULT 0,
    CHECK((role IS NOT NULL) + (person IS NOT NULL) + (troupe IS NOT NULL) = 1)
);
CREATE TABLE cover (
    rehearsal INTEGER NOT NULL REFERENCES rehearsal(id),
    role INTEGER NOT NULL REFERENCES role(id),
    person INTEGER NOT NULL REFERENCES person(id),
    PRIMARY KEY (rehearsal, role)
);
CREATE TABLE frozen_role (
    rehearsal INTEGER NOT NULL REFERENCES rehearsal(id),
    role INTEGER NOT NULL REFERENCES role(id),
    PRIMARY KEY (rehearsal, role)
);
CREATE TABLE exclusion (
    slot INTEGER NOT NULL REFERENCES slot(id),
    person INTEGER NOT NULL REFERENCES person(id),
    PRIMARY KEY (slot, person)
);
CREATE TABLE frozen (
    rehearsal INTEGER PRIMARY KEY REFERENCES rehearsal(id)
);
CREATE TABLE called (
    slot INTEGER NOT NULL REFERENCES slot(id),
    person INTEGER NOT NULL REFERENCES person(id),
    PRIMARY KEY (slot, person)
);
CREATE TABLE auxiliary (
    id INTEGER PRIMARY KEY,
    person INTEGER NOT NULL REFERENCES person(id),
    day TEXT NOT NULL,
    start TEXT NOT NULL,
    end TEXT NOT NULL,
    kind TEXT NOT NULL CHECK(kind IN ('Maske','Kostümanprobe'))
);
CREATE TABLE guest_hold (
    rehearsal INTEGER NOT NULL REFERENCES rehearsal(id),
    person INTEGER NOT NULL REFERENCES person(id),
    a INTEGER NOT NULL,
    b INTEGER NOT NULL,
    release TEXT,
    PRIMARY KEY (rehearsal, person, a, b)
);
CREATE TABLE publication (day TEXT PRIMARY KEY);
CREATE TABLE published (
    day TEXT NOT NULL REFERENCES publication(day),
    rehearsal INTEGER NOT NULL REFERENCES rehearsal(id),
    start TEXT NOT NULL,
    end TEXT NOT NULL,
    room INTEGER NOT NULL REFERENCES room(id),
    status TEXT NOT NULL,
    PRIMARY KEY (day, rehearsal)
);
CREATE TABLE journal (
    id INTEGER PRIMARY KEY,
    rehearsal INTEGER NOT NULL REFERENCES rehearsal(id),
    stamp TEXT NOT NULL DEFAULT CURRENT_TIMESTAMP,
    note TEXT NOT NULL
);
