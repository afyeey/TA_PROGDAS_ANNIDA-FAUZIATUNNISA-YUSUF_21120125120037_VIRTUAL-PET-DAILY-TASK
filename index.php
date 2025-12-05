<?php

error_reporting(E_ALL);
ini_set('display_errors', 1);

date_default_timezone_set('Asia/Jakarta');
session_start();
require_once 'Pet.php';

function dataPath() { return __DIR__ . '/data'; }
function petFile() { return dataPath() . '/pet.json'; }

function ensureDataDir() {
    if (!file_exists(dataPath())) {
        mkdir(dataPath(), 0755, true);
    }
    if (!file_exists(petFile())) {
        $default = new Pet();
        file_put_contents(petFile(), json_encode($default->toArray(), JSON_PRETTY_PRINT));
    }
}

function loadPet() {
    ensureDataDir();
    $json = @file_get_contents(petFile());
    if (!$json) {
        $p = new Pet();
        file_put_contents(petFile(), json_encode($p->toArray(), JSON_PRETTY_PRINT));
        return $p;
    }
    $arr = json_decode($json, true);
    if (!is_array($arr)) {
        $p = new Pet();
        file_put_contents(petFile(), json_encode($p->toArray(), JSON_PRETTY_PRINT));
        return $p;
    }
    $p = Pet::fromArray($arr);

    // update status by time elapsed
    $elapsed = time() - $p->getLastUpdate();
    $minutes = (int) floor($elapsed / 60);
    if ($minutes > 0) $p->passTime($minutes);

    return $p;
}

function savePet($pet) {
    ensureDataDir();
    file_put_contents(petFile(), json_encode($pet->toArray(), JSON_PRETTY_PRINT));
}

// load
$pet = loadPet();
$message = "";

// handle actions (POST)
if ($_SERVER['REQUEST_METHOD'] === 'POST') {
    $action = $_POST['action'] ?? '';

    if ($action === 'feed') {
        $pet->feed();
        $message = "Kamu memberi makan {$pet->getName()}.";
        savePet($pet);

    } elseif ($action === 'play') {
        $pet->play();
        $message = "{$pet->getName()} bermain dan jadi lebih senang!";
        savePet($pet);

    } elseif ($action === 'clean') {
        $pet->clean();
        $message = "{$pet->getName()} sudah dibersihkan.";
        savePet($pet);

    } elseif ($action === 'rename') {
        $new = trim($_POST['name'] ?? '');
        if ($new !== '') {
            $pet->setName($new);
            $message = "Nama diganti menjadi {$pet->getName()}.";
            savePet($pet);
        } else {
            $message = "Nama tidak boleh kosong.";
        }

    } elseif ($action === 'reset') {
        $pet = new Pet();
        savePet($pet);
        $message = "Data direset.";
    } elseif ($action === 'add_task') {
        $name = trim($_POST['task_name']);
        $deadline = $_POST['deadline'];
        $priority = $_POST['priority'];

        if ($name !== '') {
            $pet->addTask($name, $deadline, $priority);
            savePet($pet);
            $message = "Tugas ditambahkan!";
        }

    } elseif ($action === 'done_task') {
        $id = $_POST['task_id'];
        $pet->completeTask($id);
        savePet($pet);
        $message = "Tugas selesai!";

    } elseif ($action === 'delete_task') {
        $id = $_POST['task_id'];
        $pet->deleteTask($id);
        savePet($pet);
        $message = "Tugas dihapus!";
    }

}

// prepare data for chart
$history = $pet->getHistory();
$labels = array_map(function($h){ return $h['time']; }, $history);
$hungerData = array_map(function($h){ return $h['hunger']; }, $history);
$happyData = array_map(function($h){ return $h['happiness']; }, $history);
$cleanData = array_map(function($h){ return $h['cleanliness']; }, $history);

$gif = "happy pet.gif";

if ($pet ->getHunger() > 60 || $pet->getHappiness() < 40){
    $gif = "sad pet.gif";
}

?>
<!doctype html>
<html lang="id">
<head>
<meta charset="utf-8">
<meta name="viewport" content="width=device-width,initial-scale=1">
<title>Virtual Pet — Monitoring & Daily Tasks</title>
<link rel="stylesheet" href="style.css">

<!-- Chart.js CDN -->
<script src="https://cdn.jsdelivr.net/npm/chart.js"></script>
</head>

<body>
<div class="container">
    <h1>Virtual Pet — Monitoring & Daily Tasks</h1>

    <div class="dashboard">

        <div class="pet-card">
            <!-- GIF pet -->
            <img src="<?= $gif ?>" alt="pet" class="pet-gif">

            <h2 class="pet-name"><?= htmlspecialchars($pet->getName()) ?></h2>
            <p class="message"><?= htmlspecialchars($message) ?></p>

            <div class="status">
                <label>Hunger (lapar)</label>
                <div class="progress"><div class="bar" style="width: <?= 100 - $pet->getHunger() ?>%"></div></div>
                <small><?= 100 - $pet->getHunger() ?>% (kenyang)</small>

                <label>Happiness (senang)</label>
                <div class="progress"><div class="bar" style="width: <?= $pet->getHappiness() ?>%"></div></div>
                <small><?= $pet->getHappiness() ?>%</small>

                <label>Cleanliness (bersih)</label>
                <div class="progress"><div class="bar" style="width: <?= $pet->getCleanliness() ?>%"></div></div>
                <small><?= $pet->getCleanliness() ?>%</small>
            </div>

            <form method="post" class="actions">
                <button name="action" value="feed" class="btn">Feed 🍖</button>
                <button name="action" value="play" class="btn">Play ⚽</button>
                <button name="action" value="clean" class="btn">Clean 🧽</button>
                <input type="text" name="name" placeholder="Rename...">
                <button name="action" value="rename" class="btn small">Rename</button>
                <button name="action" value="reset" class="btn warn">Reset</button>
            </form>

            <p class="last">Last update: <?= date('Y-m-d H:i:s', $pet->getLastUpdate()) ?></p>
        </div>

    <!--ini task manager-->
        <div class="task-card">
            <h3>Daily Tasks</h3>

            <!-- Add Task Form -->
            <form method="post" class="task-form">
                <input type="hidden" name="action" value="add_task">

                <input type="text" name="task_name" placeholder="Nama tugas..." required>

                <div class="task-row">
                    <input type="datetime-local" name="deadline" required>
                    <select name="priority">
                        <option value="low">Low</option>
                        <option value="medium">Medium</option>
                        <option value="high">High</option>
                    </select>
                    <button class="btn add-btn">Add</button>
                </div>
            </form>

            <!-- Sort -->
            <label class="sort-label">Sort:</label>
            <select onchange="sortTasks(this.value)" class="sort-select">
                <option value="high">Priority (High → Low)</option>
                <option value="low">Priority (Low → High)</option>
                <option value="date">Deadline (Terdekat)</option>
            </select>

            <div class="task-list" id="taskList">
                <?php foreach ($pet->getTasks() as $t): ?>
                <div class="task-item <?= $t['status'] === 'done' ? 'done' : '' ?>" data-priority="<?= $t['priority'] ?>" data-deadline="<?= $t['deadline'] ?>">

                    <!-- Checkbox mark done -->
                    <form method="post">
                        <input type="hidden" name="action" value="done_task">
                        <input type="hidden" name="task_id" value="<?= $t['id'] ?>">
                        <input type="checkbox" class="task-check" onchange="this.form.submit()" <?= $t['status']==='done'?'checked':'' ?>>
                    </form>

                    <!-- Task info -->
                    <div class="task-info">
                        <span class="task-name"><?= htmlspecialchars($t['name']) ?></span>
                        <div class="task-meta">
                            <span class="badge <?= $t['priority'] ?>">
                                <?= strtoupper($t['priority']) ?>
                            </span>
                            <span class="deadline">Due: <?= $t['deadline'] ?></span>
                        </div>
                    </div>

                    <!-- Delete button -->
                    <form method="post">
                        <input type="hidden" name="action" value="delete_task">
                        <input type="hidden" name="task_id" value="<?= $t['id'] ?>">
                        <button class="delete-btn">×</button>
                    </form>

                </div>
                <?php endforeach; ?>
            </div>
        </div>

        <div class="chart-card">
            <h3>Status History</h3>
            <canvas id="historyChart" height="200"></canvas>
            <p class="note">Note: Status berubah otomatis seiring waktu.</p>
        </div>
    </div>
</div>

<script>
// data from PHP
const labels = <?= json_encode($labels) ?>;
const hunger = <?= json_encode($hungerData) ?>;
const happy = <?= json_encode($happyData) ?>;
const clean = <?= json_encode($cleanData) ?>;

const ctx = document.getElementById('historyChart').getContext('2d');
const chart = new Chart(ctx, {
    type: 'line',
    data: {
        labels: labels,
        datasets: [
            { label: 'Hunger (0=kenyang,100=laper)', data: hunger, fill: false, tension: 0.3 },
            { label: 'Happiness', data: happy, fill: false, tension: 0.3 },
            { label: 'Cleanliness', data: clean, fill: false, tension: 0.3 }
        ]
    },
    options: {
        responsive: true,
        plugins: {
            legend: { position: 'top' }
        },
        scales: {
            y: { suggestedMin: 0, suggestedMax: 100 }
        }
    }
});
</script>
<script>
function sortTasks(type) {
    let list = document.getElementById("taskList");
    let items = [...list.children];

    if (type === 'high') {
        items.sort((a,b) => 
            importance(b.dataset.priority) - importance(a.dataset.priority)
        );
    }
    else if (type === 'low') {
        items.sort((a,b) => 
            importance(a.dataset.priority) - importance(b.dataset.priority)
        );
    }
    else if (type === 'date') {
        items.sort((a,b) => 
            new Date(a.dataset.deadline) - new Date(b.dataset.deadline)
        );
    }

    items.forEach(i => list.appendChild(i));
}

function importance(p) {
    if (p === 'high') return 3;
    if (p === 'medium') return 2;
    return 1;
}
</script>

</body>
</html>