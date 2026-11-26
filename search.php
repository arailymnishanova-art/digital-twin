
<?php
session_start();
require_once __DIR__ . "/config/db.php";

if (!isset($_SESSION["user_id"])) {
    header("Location: login.php");
    exit;
}

$userId = (int) $_SESSION["user_id"];

$allowedMoods = [
    "😊 Қуанышты",
    "😌 Сабырлы",
    "😔 Көңілсіз",
    "😴 Шаршаған"
];

// Іздеу параметрлері
$search = trim($_GET["search"] ?? "");
$mood = $_GET["mood"] ?? "";
$dateFrom = $_GET["date_from"] ?? "";
$dateTo = $_GET["date_to"] ?? "";
$sort = $_GET["sort"] ?? "newest";

// Сүзгілерді тексеру
if (!in_array($mood, $allowedMoods, true)) {
    $mood = "";
}

function validDate($date) {
    if ($date === "") {
        return true;
    }

    if (!preg_match('/^\d{4}-\d{2}-\d{2}$/', $date)) {
        return false;
    }

    return checkdate(
        (int) substr($date, 5, 2),
        (int) substr($date, 8, 2),
        (int) substr($date, 0, 4)
    );
}

$error = "";

if (!validDate($dateFrom) || !validDate($dateTo)) {
    $dateFrom = "";
    $dateTo = "";
    $error = "Күнді дұрыс енгіз.";
}

if ($dateFrom !== "" && $dateTo !== "" && $dateFrom > $dateTo) {
    $dateFrom = "";
    $dateTo = "";
    $error = "Басталу күні аяқталу күнінен кейін болмауы керек.";
}

// Сұрыптау
$orderOptions = [
    "newest" => "entry_date DESC, id DESC",
    "oldest" => "entry_date ASC, id ASC"
];

if (!isset($orderOptions[$sort])) {
    $sort = "newest";
}

$orderBy = $orderOptions[$sort];

// SQL шарттары
$where = ["user_id = ?"];
$params = [$userId];

if ($search !== "") {
    $where[] = "(title LIKE ? OR content LIKE ?)";
    $params[] = "%" . $search . "%";
    $params[] = "%" . $search . "%";
}

if ($mood !== "") {
    $where[] = "mood = ?";
    $params[] = $mood;
}

if ($dateFrom !== "") {
    $where[] = "entry_date >= ?";
    $params[] = $dateFrom;
}

if ($dateTo !== "") {
    $where[] = "entry_date <= ?";
    $params[] = $dateTo;
}

$whereSql = implode(" AND ", $where);

// Жалпы жазбалар саны
$countStmt = $pdo->prepare(
    "SELECT COUNT(*) FROM journal_entries WHERE $whereSql"
);
$countStmt->execute($params);
$totalEntries = (int) $countStmt->fetchColumn();

// Пагинация
$perPage = 5;
$totalPages = max(1, (int) ceil($totalEntries / $perPage));

$page = max(1, (int) ($_GET["page"] ?? 1));
$page = min($page, $totalPages);

$offset = ($page - 1) * $perPage;

// Жазбаларды алу
$stmt = $pdo->prepare(
    "SELECT id, title, content, mood, entry_date
     FROM journal_entries
     WHERE $whereSql
     ORDER BY $orderBy
     LIMIT $perPage OFFSET $offset"
);

$stmt->execute($params);
$entries = $stmt->fetchAll(PDO::FETCH_ASSOC);

// Бет сілтемелеріне сүзгілерді қосу
$queryParams = [
    "search" => $search,
    "mood" => $mood,
    "date_from" => $dateFrom,
    "date_to" => $dateTo,
    "sort" => $sort
];

$queryParams = array_filter($queryParams, function ($value) {
    return $value !== "";
});
?>

<!DOCTYPE html>
<html lang="kk">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">

    <title>Жазбаларды іздеу | Digital Twin</title>

    <style>
        * {
            box-sizing: border-box;
        }

        body {
            margin: 0;
            padding: 30px 16px;
            background: #f4f5fa;
            color: #252842;
            font-family: Arial, sans-serif;
        }

        main {
            max-width: 720px;
            margin: auto;
        }

        .card {
            background: white;
            padding: 24px;
            margin-bottom: 20px;
            border-radius: 18px;
            box-shadow: 0 8px 25px #2528420d;
        }

        input, select {
            width: 100%;
            padding: 12px;
            border: 1px solid #dcdfea;
            border-radius: 10px;
            font: inherit;
        }

        label {
            display: block;
            margin: 14px 0 7px;
            font-weight: 600;
        }

        button {
            margin-top: 18px;
            padding: 12px 20px;
            border: 0;
            border-radius: 10px;
            background: #7067e8;
            color: white;
            cursor: pointer;
            font: inherit;
        }

        a {
            color: #6258dc;
            text-decoration: none;
        }

        .entry {
            padding: 18px 0;
            border-bottom: 1px solid #eeeef5;
            overflow-wrap: anywhere;
        }

        .muted {
            color: #777b8e;
        }

        .pagination {
            display: flex;
            justify-content: center;
            align-items: center;
            flex-wrap: wrap;
            gap: 15px;
            margin-top: 25px;
        }

        .pagination a {
            background: #7067e8;
            color: white;
            padding: 10px 15px;
            border-radius: 9px;
        }

        .message {
            padding: 12px;
            background: #f0eaff;
            border-radius: 8px;
        }

        @media(max-width: 480px) {
            .card {
                padding: 18px;
            }
        }
    </style>
</head>

<body>

<main>

    <p>
        <a href="dashboard.php">← Жеке кабинетке қайту</a>
    </p>

    <section class="card">

        <h1>Күнделік жазбаларын іздеу 🔎</h1>

        <p class="muted">
            Жазбаларыңды ізде, сүзгіле және сұрыпта.
        </p>

        <form method="GET" action="search.php">

            <label for="search">Іздеу</label>
            <input
                type="text"
                id="search"
                name="search"
                placeholder="Тақырып немесе мәтін..."
                value="<?= htmlspecialchars($search, ENT_QUOTES, "UTF-8") ?>"
            >

            <label for="mood">Көңіл күй</label>
            <select id="mood" name="mood">
                <option value="">Барлық көңіл күй</option>

                <?php foreach ($allowedMoods as $item): ?>
                    <option
                        value="<?= htmlspecialchars($item, ENT_QUOTES, "UTF-8") ?>"
                        <?= $mood === $item ? "selected" : "" ?>
                    >
                        <?= htmlspecialchars($item, ENT_QUOTES, "UTF-8") ?>
                    </option>
                <?php endforeach; ?>
            </select>

            <label for="date_from">Басталу күні</label>
            <input
                type="date"
                id="date_from"
                name="date_from"
                value="<?= htmlspecialchars($dateFrom, ENT_QUOTES, "UTF-8") ?>"
            >

            <label for="date_to">Аяқталу күні</label>
            <input
                type="date"
                id="date_to"
                name="date_to"
                value="<?= htmlspecialchars($dateTo, ENT_QUOTES, "UTF-8") ?>"
            >

            <label for="sort">Сұрыптау</label>
            <select id="sort" name="sort">
                <option value="newest" <?= $sort === "newest" ? "selected" : "" ?>>
                    Жаңа жазбалар бірінші
                </option>

                <option value="oldest" <?= $sort === "oldest" ? "selected" : "" ?>>
                    Ескі жазбалар бірінші
                </option>
            </select>

            <button type="submit">Іздеу</button>

            <a href="search.php">Тазалау</a>

        </form>

        <?php if ($error !== ""): ?>
            <p class="message">
                <?= htmlspecialchars($error, ENT_QUOTES, "UTF-8") ?>
            </p>
        <?php endif; ?>

        <p class="muted">
            Табылған жазбалар: <?= $totalEntries ?>
        </p>

        <?php if (empty($entries)): ?>

            <p class="muted">Жазбалар табылмады.</p>

        <?php else: ?>

            <?php foreach ($entries as $entry): ?>

                <article class="entry">

                    <h3>
                        <?= htmlspecialchars($entry["title"], ENT_QUOTES, "UTF-8") ?>
                    </h3>

                    <p class="muted">
                        <?= htmlspecialchars($entry["entry_date"], ENT_QUOTES, "UTF-8") ?>

                        <?php if (!empty($entry["mood"])): ?>
                            · <?= htmlspecialchars($entry["mood"], ENT_QUOTES, "UTF-8") ?>
                        <?php endif; ?>
                    </p>

                    <p>
                        <?= nl2br(htmlspecialchars($entry["content"], ENT_QUOTES, "UTF-8")) ?>
                    </p>

                </article>

            <?php endforeach; ?>

        <?php endif; ?>

        <?php if ($totalPages > 1): ?>

            <nav class="pagination">

                <?php if ($page > 1): ?>
                    <a href="?<?= htmlspecialchars(
                        http_build_query(array_merge($queryParams, ["page" => $page - 1])),
                        ENT_QUOTES,
                        "UTF-8"
                    ) ?>">
                        ← Алдыңғы
                    </a>
                <?php endif; ?>

                <span><?= $page ?> / <?= $totalPages ?> бет</span>

                <?php if ($page < $totalPages): ?>
                    <a href="?<?= htmlspecialchars(
                        http_build_query(array_merge($queryParams, ["page" => $page + 1])),
                        ENT_QUOTES,
                        "UTF-8"
                    ) ?>">
                        Келесі →
                    </a>
                <?php endif; ?>

            </nav>

        <?php endif; ?>

    </section>

</main>

</body>
</html>
