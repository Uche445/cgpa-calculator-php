<?php
/**
 * Trinity University CGPA Calculator (5.0 scale)
 * Single file, no database. Works on any PHP 7.4+ host.
 */

const SCHOOL = 'Trinity University, Lagos';

// Score band => [letter, grade point]
function grade_for(float $score): array {
    if ($score >= 70) return ['A', 5];
    if ($score >= 60) return ['B', 4];
    if ($score >= 50) return ['C', 3];
    if ($score >= 45) return ['D', 2];
    if ($score >= 40) return ['E', 1];
    return ['F', 0];
}

function classify(float $cgpa): string {
    if ($cgpa >= 4.50) return 'First Class';
    if ($cgpa >= 3.50) return 'Second Class Upper';
    if ($cgpa >= 2.40) return 'Second Class Lower';
    if ($cgpa >= 1.50) return 'Third Class';
    if ($cgpa >= 1.00) return 'Pass';
    return 'Fail';
}

function h(string $s): string {
    return htmlspecialchars($s, ENT_QUOTES, 'UTF-8');
}

$errors = [];
$rows = [];
$semesters = [];
$result = null;
$name = '';
$matric = '';

if ($_SERVER['REQUEST_METHOD'] === 'POST') {
    $name   = trim($_POST['name'] ?? '');
    $matric = trim($_POST['matric'] ?? '');
    $codes  = $_POST['code'] ?? [];
    $units  = $_POST['units'] ?? [];
    $scores = $_POST['score'] ?? [];
    $sems   = $_POST['semester'] ?? [];

    if ($name === '') $errors[] = 'Enter the student name.';

    $count = is_array($codes) ? count($codes) : 0;
    for ($i = 0; $i < $count; $i++) {
        $code  = trim((string)($codes[$i] ?? ''));
        $u     = trim((string)($units[$i] ?? ''));
        $s     = trim((string)($scores[$i] ?? ''));
        $sem   = trim((string)($sems[$i] ?? 'Year 1, First Semester'));

        // Skip fully empty rows
        if ($code === '' && $u === '' && $s === '') continue;

        $line = $i + 1;
        if ($code === '') { $errors[] = "Row $line: enter the course code."; continue; }
        if (!ctype_digit($u) || (int)$u < 1 || (int)$u > 10) {
            $errors[] = "Row $line ($code): units must be a whole number from 1 to 10."; continue;
        }
        if (!is_numeric($s) || $s < 0 || $s > 100) {
            $errors[] = "Row $line ($code): score must be a number from 0 to 100."; continue;
        }

        [$letter, $gp] = grade_for((float)$s);
        $rows[] = [
            'sem' => $sem, 'code' => strtoupper($code),
            'units' => (int)$u, 'score' => (float)$s,
            'letter' => $letter, 'gp' => $gp, 'qp' => $gp * (int)$u,
        ];
    }

    if (!$rows && !$errors) $errors[] = 'Add at least one course.';

    if (!$errors) {
        $tu = 0; $tqp = 0;
        foreach ($rows as $r) {
            $semesters[$r['sem']]['units'] = ($semesters[$r['sem']]['units'] ?? 0) + $r['units'];
            $semesters[$r['sem']]['qp']    = ($semesters[$r['sem']]['qp'] ?? 0) + $r['qp'];
            $semesters[$r['sem']]['rows'][] = $r;
            $tu += $r['units']; $tqp += $r['qp'];
        }
        $cgpa = $tu > 0 ? round($tqp / $tu, 2) : 0.0;
        $result = ['units' => $tu, 'qp' => $tqp, 'cgpa' => $cgpa, 'class' => classify($cgpa)];
    }
}

$semOptions = [];
foreach ([1, 2, 3, 4, 5] as $y) {
    foreach (['First', 'Second'] as $s) $semOptions[] = "Year $y, $s Semester";
}

// Rows to redisplay in the form
$formRows = $rows ?: [];
if ($_SERVER['REQUEST_METHOD'] === 'POST' && $errors) {
    $formRows = [];
    foreach (($_POST['code'] ?? []) as $i => $c) {
        $formRows[] = [
            'sem' => $_POST['semester'][$i] ?? '', 'code' => $c,
            'units' => $_POST['units'][$i] ?? '', 'score' => $_POST['score'][$i] ?? '',
        ];
    }
}
if (!$formRows) {
    $formRows = [['sem' => $semOptions[0], 'code' => '', 'units' => '', 'score' => '']];
}
?>
<!DOCTYPE html>
<html lang="en">
<head>
<meta charset="utf-8">
<meta name="viewport" content="width=device-width, initial-scale=1">
<title>CGPA Calculator · <?= h(SCHOOL) ?></title>
<style>
  :root {
    --ink: #1c2540; --paper: #f6f7fb; --card: #ffffff; --line: #d9deeb;
    --navy: #1d3a8a; --gold: #c8960c; --good: #1e7a4f; --bad: #b3261e;
  }
  * { box-sizing: border-box; }
  body { margin: 0; font: 16px/1.5 Georgia, 'Times New Roman', serif; color: var(--ink); background: var(--paper); }
  header { background: var(--navy); color: #fff; padding: 28px 20px; border-bottom: 4px solid var(--gold); }
  header h1 { margin: 0; font-size: 1.7rem; }
  header p { margin: 4px 0 0; opacity: .85; font-family: system-ui, sans-serif; font-size: .95rem; }
  main { max-width: 920px; margin: 0 auto; padding: 24px 16px 64px; font-family: system-ui, sans-serif; }
  section { background: var(--card); border: 1px solid var(--line); border-radius: 6px; padding: 20px; margin-bottom: 20px; }
  h2 { margin: 0 0 14px; font-family: Georgia, serif; font-size: 1.25rem; }
  label { display: block; font-size: .85rem; margin-bottom: 4px; color: #4a5372; }
  input, select { width: 100%; padding: 9px 10px; border: 1px solid var(--line); border-radius: 4px; font: inherit; background: #fff; }
  input:focus, select:focus, button:focus-visible { outline: 3px solid #9db4f5; outline-offset: 1px; }
  .two { display: grid; grid-template-columns: 1fr 1fr; gap: 12px; }
  .course { display: grid; grid-template-columns: 2fr 1.2fr .7fr .8fr auto; gap: 8px; align-items: end; margin-bottom: 10px; }
  button { font: inherit; cursor: pointer; border-radius: 4px; padding: 9px 14px; border: 1px solid var(--navy); }
  .primary { background: var(--navy); color: #fff; }
  .ghost { background: #fff; color: var(--navy); }
  .remove { border-color: var(--line); color: var(--bad); background: #fff; }
  .actions { display: flex; gap: 10px; flex-wrap: wrap; margin-top: 8px; }
  .errors { border-left: 4px solid var(--bad); background: #fdecea; padding: 12px 16px; margin-bottom: 20px; border-radius: 4px; }
  .errors ul { margin: 0; padding-left: 18px; }
  .summary { display: grid; grid-template-columns: repeat(3, 1fr); gap: 12px; margin-bottom: 18px; }
  .stat { border: 1px solid var(--line); border-radius: 6px; padding: 12px 14px; }
  .stat b { display: block; font: 700 1.9rem Georgia, serif; color: var(--navy); }
  .stat span { font-size: .85rem; color: #4a5372; }
  table { width: 100%; border-collapse: collapse; font-size: .92rem; margin-bottom: 6px; }
  th, td { text-align: left; padding: 7px 8px; border-bottom: 1px solid var(--line); }
  th { color: #4a5372; font-weight: 600; }
  .sem-title { display: flex; justify-content: space-between; margin: 18px 0 6px; font-weight: 600; }
  .scale td, .scale th { padding: 4px 8px; }
  footer { text-align: center; font-size: .8rem; color: #6a7392; }
  @media (max-width: 640px) {
    .two, .summary { grid-template-columns: 1fr; }
    .course { grid-template-columns: 1fr 1fr; }
    .course .wide { grid-column: 1 / -1; }
  }
  @media print { header button, .actions, form { display: none; } }
</style>
</head>
<body>
<header>
  <h1>CGPA Calculator</h1>
  <p><?= h(SCHOOL) ?> · 5.0 grading scale</p>
</header>

<main>
<?php if ($errors): ?>
  <div class="errors" role="alert">
    <strong>Fix these and calculate again:</strong>
    <ul><?php foreach ($errors as $e): ?><li><?= h($e) ?></li><?php endforeach; ?></ul>
  </div>
<?php endif; ?>

<?php if ($result): ?>
  <section aria-live="polite">
    <h2>Result for <?= h($name) ?><?= $matric !== '' ? ' (' . h($matric) . ')' : '' ?></h2>
    <div class="summary">
      <div class="stat"><b><?= number_format($result['cgpa'], 2) ?></b><span>CGPA</span></div>
      <div class="stat"><b><?= $result['units'] ?></b><span>Total units</span></div>
      <div class="stat"><b style="font-size:1.25rem"><?= h($result['class']) ?></b><span>Degree class</span></div>
    </div>

    <?php foreach ($semesters as $label => $sem): ?>
      <div class="sem-title">
        <span><?= h($label) ?></span>
        <span>GPA <?= number_format($sem['qp'] / $sem['units'], 2) ?></span>
      </div>
      <table>
        <tr><th>Course</th><th>Units</th><th>Score</th><th>Grade</th><th>Points</th><th>Quality pts</th></tr>
        <?php foreach ($sem['rows'] as $r): ?>
          <tr>
            <td><?= h($r['code']) ?></td><td><?= $r['units'] ?></td>
            <td><?= rtrim(rtrim(number_format($r['score'], 1), '0'), '.') ?></td>
            <td><?= $r['letter'] ?></td><td><?= $r['gp'] ?></td><td><?= $r['qp'] ?></td>
          </tr>
        <?php endforeach; ?>
      </table>
    <?php endforeach; ?>
    <div class="actions"><button class="ghost" type="button" onclick="window.print()">Print result</button></div>
  </section>
<?php endif; ?>

<form method="post" action="" novalidate>
  <section>
    <h2>Student</h2>
    <div class="two">
      <div><label for="name">Full name</label><input id="name" name="name" value="<?= h($name) ?>" required></div>
      <div><label for="matric">Matric number (optional)</label><input id="matric" name="matric" value="<?= h($matric) ?>"></div>
    </div>
  </section>

  <section>
    <h2>Courses</h2>
    <div id="courses">
      <?php foreach ($formRows as $r): ?>
        <div class="course">
          <div class="wide"><label>Semester</label>
            <select name="semester[]">
              <?php foreach ($semOptions as $o): ?>
                <option<?= ($r['sem'] === $o) ? ' selected' : '' ?>><?= h($o) ?></option>
              <?php endforeach; ?>
            </select></div>
          <div><label>Course code</label><input name="code[]" value="<?= h((string)$r['code']) ?>" placeholder="CSC 201"></div>
          <div><label>Units</label><input name="units[]" type="number" min="1" max="10" value="<?= h((string)$r['units']) ?>"></div>
          <div><label>Score (0–100)</label><input name="score[]" type="number" min="0" max="100" step="0.1" value="<?= h((string)$r['score']) ?>"></div>
          <button type="button" class="remove" onclick="removeRow(this)" aria-label="Remove course">Remove</button>
        </div>
      <?php endforeach; ?>
    </div>
    <div class="actions">
      <button type="button" class="ghost" onclick="addRow()">Add course</button>
      <button type="submit" class="primary">Calculate CGPA</button>
    </div>
  </section>
</form>

<section>
  <h2>Grading scale</h2>
  <table class="scale">
    <tr><th>Score</th><th>Grade</th><th>Points</th><th></th><th>CGPA</th><th>Class</th></tr>
    <tr><td>70–100</td><td>A</td><td>5</td><td></td><td>4.50–5.00</td><td>First Class</td></tr>
    <tr><td>60–69</td><td>B</td><td>4</td><td></td><td>3.50–4.49</td><td>Second Class Upper</td></tr>
    <tr><td>50–59</td><td>C</td><td>3</td><td></td><td>2.40–3.49</td><td>Second Class Lower</td></tr>
    <tr><td>45–49</td><td>D</td><td>2</td><td></td><td>1.50–2.39</td><td>Third Class</td></tr>
    <tr><td>40–44</td><td>E</td><td>1</td><td></td><td>1.00–1.49</td><td>Pass</td></tr>
    <tr><td>0–39</td><td>F</td><td>0</td><td></td><td>Below 1.00</td><td>Fail</td></tr>
  </table>
  <p style="font-size:.85rem;color:#4a5372;margin:8px 0 0">CGPA = total quality points ÷ total units, where quality points = grade points × course units. Adjust the scale in <code>grade_for()</code> and <code>classify()</code> if your department uses different bands.</p>
</section>
<footer>Uzoma Uche's Project · CGPA calculator</footer>
</main>

<script>
function addRow() {
  var wrap = document.getElementById('courses');
  var last = wrap.lastElementChild;
  var copy = last.cloneNode(true);
  var sem = last.querySelector('select').value;
  copy.querySelectorAll('input').forEach(function (i) { i.value = ''; });
  copy.querySelector('select').value = sem;
  wrap.appendChild(copy);
  copy.querySelector('input').focus();
}
function removeRow(btn) {
  var wrap = document.getElementById('courses');
  if (wrap.children.length > 1) btn.closest('.course').remove();
}
</script>
</body>
</html>
