<?php
require __DIR__ . '/config.php';
ini_set('display_errors', 1);
error_reporting(E_ALL);
session_start();

$name = trim($_GET['name'] ?? '');
$min_price = isset($_GET['min_price']) ? (int)$_GET['min_price'] : null;
$max_price = isset($_GET['max_price']) ? (int)$_GET['max_price'] : null;
$sort = $_GET['sort'] ?? 'price_asc';

$rakutenResults = [];
$debug_status = "未実行";

$invalid_range = false;

if ($min_price !== null && $max_price !== null && $min_price > $max_price) {
    $min_price = $max_price = null; // fallback if range is invalid
    $invalid_range = true;
    $debug_status = "⚠️ 範囲が無効だったため、価格フィルターを無効化しました。";
}

// --- Rakuten API Fetch ---
if ($name !== '') {
    $app_id = "1015323449707888678";
    $keyword = urlencode($name);
    $api_url = "https://app.rakuten.co.jp/services/api/IchibaItem/Search/20170706";
    $api_url .= "?applicationId={$app_id}&keyword={$keyword}&hits=30&sort=standard";

    $response = @file_get_contents($api_url);
    if ($response !== false) {
        $data = json_decode($response, true);
        $debug_status = "✅ 楽天APIから直接取得しました。";
    } else {
        $debug_status = "❌ 楽天API呼び出しに失敗しました。";
        $data = null;
    }
}

// --- Filter and Sort ---
if (!empty($data['Items'])) {
    foreach ($data['Items'] as $r) {
        if (!isset($r['Item']) || !is_array($r['Item'])) continue;

        $item = $r['Item'];
        if (!isset($item['itemName'], $item['itemPrice'], $item['itemUrl'])) continue;

        $price = (int)$item['itemPrice'];

        if (
            ($min_price !== null && $price < $min_price) ||
            ($max_price !== null && $price > $max_price)
        ) {
            continue;
        }

        $rakutenResults[] = $item;
    }

    usort($rakutenResults, function ($a, $b) use ($sort) {
        $a_price = (int)$a['itemPrice'];
        $b_price = (int)$b['itemPrice'];
        return $sort === 'price_desc' ? $b_price <=> $a_price : $a_price <=> $b_price;
    });
}
?>

<!DOCTYPE html>
<html lang="ja">
<head>
  <meta charset="UTF-8">
  <title>検索結果 – <?= htmlspecialchars($name) ?></title>
  <link rel="stylesheet" href="style.css">
</head>
<body>

<div class="container card">
  <h2>「<?= htmlspecialchars($name) ?>」の購入候補</h2>

<!--
  //--Debug Panel 
  <div style="font-size: 0.9em; color: gray; border: 1px dashed #ccc; padding: 10px; margin-bottom: 10px;">
  <strong>デバッグ内容:</strong><br>
  キーワード: <?= htmlspecialchars($name) ?><br>
  API ステータス: <?= $debug_status ?><br>
  API結果: <?= isset($data['Items']) ? count($data['Items']) : 0 ?> 件<br>
  フィルター後: <?= count($rakutenResults) ?> 件<br>
  並び順: <?= $sort === 'price_desc' ? '価格の高い順' : '価格の安い順' ?><br>
  価格範囲: <?= ($min_price !== null || $max_price !== null) 
    ? ($min_price ?? '下限なし') . "円 ～ " . ($max_price ?? '上限なし') . "円"
    : '指定なし' ?>
</div>
-->


  <!-- Re-search form -->
<form method="get" action="result.php">
  <label for="sort">並び順：</label>
  <select name="sort" id="sort">
    <option value="price_asc" <?= $sort === 'price_asc' ? 'selected' : '' ?>>価格の安い順</option>
    <option value="price_desc" <?= $sort === 'price_desc' ? 'selected' : '' ?>>価格の高い順</option>
  </select>

  <label style="margin-left: 20px;">価格範囲：</label>
  <input type="number" name="min_price" value="<?= htmlspecialchars($_GET['min_price'] ?? 1) ?>" min="1" max="99999" style="width:80px;"> 円 ～
  <input type="number" name="max_price" value="<?= htmlspecialchars($_GET['max_price'] ?? 10000) ?>" min="1" max="99999" style="width:80px;"> 円

  <input type="hidden" name="name" value="<?= htmlspecialchars($name) ?>">
  <button class="btn btn-secondary">再検索</button>
</form>

  <br>
  <a href="form.php?name=<?= urlencode($name) ?>&price=<?= urlencode($price_base ?? '') ?>" class="btn btn-secondary">検索に戻る</a>

  <?php if (empty($rakutenResults)): ?>
    <p>条件に合致する商品が見つかりませんでした。</p>
    <?php if (!empty($data['Items'])): ?>
      <p>※ <?= count($data['Items']) ?> 件の商品は見つかりましたが、価格条件に合致しませんでした。</p>
    <?php else: ?>
      <p>※ 楽天の商品データが見つかりませんでした。キーワードを変更して再検索してください。</p>
    <?php endif; ?>
  <?php else: ?>
    <table class="data-table">
      <tr>
        <th>商品名</th>
        <th>価格</th>
        <th>購入リンク</th>
      </tr>
      <?php foreach ($rakutenResults as $item): ?>
        <tr>
          <td><?= htmlspecialchars($item['itemName']) ?></td>
          <td style="text-align:right"><?= number_format($item['itemPrice']) ?>円</td>
          <td><a href="<?= htmlspecialchars($item['itemUrl']) ?>" target="_blank" class="btn btn-small">購入</a></td>
        </tr>
      <?php endforeach ?>
    </table>
  <?php endif; ?>

  <br>
  <!-- Re-search form -->
  <form method="get" action="result.php">
    <input type="hidden" name="name" value="<?= htmlspecialchars($name) ?>">
    <input type="hidden" name="price" value="<?= htmlspecialchars($price_base ?? '') ?>">
    <label for="sort">並び順：</label>
    <select name="sort" id="sort">
      <option value="price_asc" <?= $sort === 'price_asc' ? 'selected' : '' ?>>価格の安い順</option>
      <option value="price_desc" <?= $sort === 'price_desc' ? 'selected' : '' ?>>価格の高い順</option>
    </select>

    <button class="btn btn-secondary">再検索</button>
  </form>

  <br>
  <a href="form.php?name=<?= urlencode($name) ?>&price=<?= urlencode($price_base ?? '') ?>" class="btn btn-secondary">検索に戻る</a>
</div>

</body>
</html>
