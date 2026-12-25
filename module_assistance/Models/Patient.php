<?php
class Patient {
    private $db;

    function __construct() {
        $this->db = Database::get();
        $this->migrateLocation();
    }

    private function migrateLocation(): void {
        try {
            foreach (['lat' => 'DECIMAL(10,7) NULL', 'lon' => 'DECIMAL(10,7) NULL', 'photo' => 'VARCHAR(255) NULL'] as $col => $def) {
                $exists = $this->db->query("SHOW COLUMNS FROM PATIENT LIKE '$col'")->fetch();
                if (!$exists) {
                    $this->db->exec("ALTER TABLE PATIENT ADD COLUMN $col $def");
                }
            }
        } catch (Throwable $e) {}
    }

    function all() {
        return $this->db->query('SELECT * FROM PATIENT ORDER BY idpatient DESC')->fetchAll();
    }

    function find($id) {
        $s = $this->db->prepare('SELECT * FROM PATIENT WHERE idpatient=?');
        $s->execute([$id]);
        return $s->fetch();
    }

    function create($d) {
        $s = $this->db->prepare('INSERT INTO PATIENT(iduser,nom,prenom,date_naissance,tel,adresse,lat,lon,contact_urgence,photo) VALUES(NULL,?,?,?,?,?,?,?,?,?)');
        $s->execute([
            $d['nom'],
            $d['prenom'],
            $d['date_naissance'],
            $d['tel'],
            $d['adresse'],
            $d['lat'] ?? null,
            $d['lon'] ?? null,
            $d['contact_urgence'],
            $d['photo'] ?? null
        ]);
        return $this->db->lastInsertId();
    }

    function update($id, $d) {
        $s = $this->db->prepare('UPDATE PATIENT SET nom=?,prenom=?,date_naissance=?,tel=?,adresse=?,lat=?,lon=?,contact_urgence=?,photo=? WHERE idpatient=?');
        $s->execute([
            $d['nom'],
            $d['prenom'],
            $d['date_naissance'],
            $d['tel'],
            $d['adresse'],
            $d['lat'] ?? null,
            $d['lon'] ?? null,
            $d['contact_urgence'],
            $d['photo'] ?? null,
            $id
        ]);
    }

    function delete($id) {
        $s = $this->db->prepare('DELETE FROM PATIENT WHERE idpatient=?');
        $s->execute([$id]);
    }
}
