<?php
// Pet.php
class Pet {
    private $name;
    private $hunger;       // 0..100 (0 kenyang, 100 lapar) — kita gunakan 0..100 tapi tampil terbalik bila perlu
    private $happiness;    // 0..100 (0 sedih, 100 senang)
    private $cleanliness;  // 0..100 (0 kotor, 100 bersih)
    private $lastUpdate;   // timestamp
    private $history;      // array of snapshots [{time, hunger, happiness, cleanliness}]
    private $tasks = [];

    public function __construct($name = "Buddy") {
        $this->name = $name;
        $this->hunger = 100;      
        $this->happiness = 0;
        $this->cleanliness = 100;
        $this->lastUpdate = time();
        $this->history = [];
        $this->pushHistory();
        $this->tasks = [];
    }

    // setter & getter (modul 6)
    public function setName($n) { $this->name = $n; }
    public function getName() { return $this->name; }

    public function getHunger() { return $this->hunger; }
    public function getHappiness() { return $this->happiness; }
    public function getCleanliness() { return $this->cleanliness; }
    public function getLastUpdate() { return $this->lastUpdate; }
    public function getHistory() { return $this->history; }

    // actions (modul 4: function & method)
    public function feed() {
        $this->hunger -= 30;
        if ($this->hunger < 0) $this->hunger = 0;
        $this->happiness += 10;
        if ($this->happiness > 100) $this->happiness = 100;
        $this->update();
    }

    public function play() {
        $this->happiness += 25;
        if ($this->happiness > 100) $this->happiness = 100;
        $this->hunger += 15;
        if ($this->hunger > 100) $this->hunger = 100;
        $this->cleanliness -= 20;
        if ($this->cleanliness < 0) $this->cleanliness = 0;
        $this->update();
    }

    public function clean() {
        $this->cleanliness = 100;
        $this->happiness += 5;
        if ($this->happiness > 100) $this->happiness = 100;
        $this->update();
    }

    // simulate passage of time in minutes (modul 3: perulangan idea tidak langsung dipakai)
    public function passTime($minutes) {
        if ($minutes <= 0) return;
        // hunger increases 1 point per minute (tweak sesuai kebutuhan)
        $this->hunger += intval($minutes * 1);
        if ($this->hunger > 100) $this->hunger = 100;
        // happiness slowly drops
        $this->happiness -= intval($minutes * 0.5);
        if ($this->happiness < 0) $this->happiness = 0;
        // cleanliness drops
        $this->cleanliness -= intval($minutes * 0.3);
        if ($this->cleanliness < 0) $this->cleanliness = 0;
        $this->update();
    }

    private function update() {
        $this->lastUpdate = time();
        $this->pushHistory();
    }
    public function addTask($name, $deadline, $priority) {
        $this->tasks[] = [
            "id" => uniqid(),
            "name" => $name,
            "deadline" => $deadline,
            "priority" => $priority,
            "status" => "pending"
        ];
    }

    public function completeTask($id) {
        foreach ($this->tasks as &$task) {
            if ($task["id"] === $id) {
                $task["status"] = "done";
                break;
            }
        }
    }

    public function deleteTask($id) {
        $this->tasks = array_filter($this->tasks, function($t) use ($id) {
            return $t["id"] !== $id;
        });
    }

    public function getTasks() {
        return $this->tasks;
    }

    private function pushHistory() {
        $this->history[] = [
            'time' => date('H:i', $this->lastUpdate),
            'hunger' => $this->hunger,
            'happiness' => $this->happiness,
            'cleanliness' => $this->cleanliness
        ];
        // keep history length reasonable (misal 48 entries)
        if (count($this->history) > 48) array_shift($this->history);
    }

    public function toArray() {
        return [
            'name' => $this->name,
            'hunger' => $this->hunger,
            'happiness' => $this->happiness,
            'cleanliness' => $this->cleanliness,
            'lastUpdate' => $this->lastUpdate,
            'history' => $this->history,
            'tasks' => $this->tasks
        ];
    }

    public static function fromArray($arr) {
        $p = new Pet(isset($arr['name']) ? $arr['name'] : "Buddy");
        $p->hunger = isset($arr['hunger']) ? intval($arr['hunger']) : 100;
        $p->happiness = isset($arr['happiness']) ? intval($arr['happiness']) : 0;
        $p->cleanliness = isset($arr['cleanliness']) ? intval($arr['cleanliness']) : 100;
        $p->lastUpdate = isset($arr['lastUpdate']) ? intval($arr['lastUpdate']) : time();
        $p->history = isset($arr['history']) && is_array($arr['history']) ? $arr['history'] : [];
        $p->tasks = $arr['tasks'] ?? [];
        return $p;
    }
}
