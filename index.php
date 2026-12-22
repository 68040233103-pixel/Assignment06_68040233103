<?php
header('Content-Type: text/html; charset=UTF-8');

$courses = [
    'web' => ['name' => 'Web Development', 'rate' => 500],
    'data' => ['name' => 'Data Analytics', 'rate' => 700],
    'ai' => ['name' => 'Artificial Intelligence', 'rate' => 900],
    'cyber' => ['name' => 'Cybersecurity', 'rate' => 800],
];

$values = [
    'applicant_code' => '',
    'full_name' => '',
    'email' => '',
    'course' => '',
    'days' => '',
];

$errors = [];
$isValid = false;
$totalFee = 0;
$selectedCourseName = '';
$isPost = ($_SERVER['REQUEST_METHOD'] ?? 'GET') === 'POST';

if ($isPost) {
    // 1. รับค่า ตรวจชนิดข้อมูล และตัดช่องว่างหัวท้าย
    foreach (array_keys($values) as $key) {
        $raw = $_POST[$key] ?? '';
        if (!is_string($raw)) {
            $errors[$key] = 'ชนิดข้อมูลไม่ถูกต้อง';
        } else {
            $values[$key] = trim($raw);
        }
    }

    // 2. ตรวจรหัสผู้สมัคร: TR ตัวพิมพ์ใหญ่ ตามด้วยตัวเลข 3 หลัก
    if (!isset($errors['applicant_code'])) {
        if ($values['applicant_code'] === '') {
            $errors['applicant_code'] = 'กรุณากรอกรหัสผู้สมัคร';
        } elseif (preg_match('/\ATR[0-9]{3}\z/', $values['applicant_code']) !== 1) {
            $errors['applicant_code'] = 'รหัสผู้สมัครต้องขึ้นต้นด้วย TR ตามด้วยตัวเลข 3 หลัก';
        }
    }

    // 3. ตรวจชื่อ-นามสกุล: ไม่ว่าง, UTF-8 ถูกต้อง, ไม่เกิน 100 จุดรหัส Unicode
    if (!isset($errors['full_name'])) {
        $fullName = $values['full_name'];
        if ($fullName === '') {
            $errors['full_name'] = 'กรุณากรอกชื่อ-นามสกุล';
        } elseif (preg_match('//u', $fullName) !== 1) {
            $errors['full_name'] = 'ข้อความต้องเป็น UTF-8 ที่ถูกต้อง';
        } else {
            if (function_exists('mb_strlen')) {
                $length = mb_strlen($fullName, 'UTF-8');
            } else {
                $length = preg_match_all('/./us', $fullName);
            }
            if ($length === false || $length > 100) {
                $errors['full_name'] = 'ชื่อ-นามสกุลต้องไม่เกิน 100 อักขระ';
            }
        }
    }

    // 4. ตรวจอีเมล: ไม่ว่าง และรูปแบบถูกต้อง
    if (!isset($errors['email'])) {
        if ($values['email'] === '') {
            $errors['email'] = 'กรุณากรอกอีเมล';
        } elseif (filter_var($values['email'], FILTER_VALIDATE_EMAIL) === false) {
            $errors['email'] = 'รูปแบบอีเมลไม่ถูกต้อง';
        }
    }

    // 5. ตรวจหลักสูตรด้วย Allowlist
    if (!isset($errors['course'])) {
        if ($values['course'] === '') {
            $errors['course'] = 'กรุณาเลือกหลักสูตรอบรม';
        } elseif (!in_array($values['course'], array_keys($courses), true)) {
            $errors['course'] = 'กรุณาเลือกหลักสูตรที่กำหนดเท่านั้น';
        }
    }

    // 6. ตรวจจำนวนวัน: จำนวนเต็ม 1-3 วัน
    if (!isset($errors['days'])) {
        $days = $values['days'];
        if ($days === '') {
            $errors['days'] = 'กรุณากรอกจำนวนวันที่อบรม';
        } elseif (preg_match('/\A[0-9]+\z/', $days) !== 1) {
            $errors['days'] = 'จำนวนวันต้องเป็นจำนวนเต็ม 1-3 วัน';
        } elseif ((int) $days < 1 || (int) $days > 3) {
            $errors['days'] = 'จำนวนวันต้องอยู่ระหว่าง 1-3 วัน';
        }
    }

    // 7. ตัดสินผลและคำนวณค่าลงทะเบียนฝั่ง Server เฉพาะเมื่อข้อมูลผ่านทุกเงื่อนไข
    $isValid = count($errors) === 0;
    if ($isValid) {
        $selectedCourse = $courses[$values['course']];
        $selectedCourseName = $selectedCourse['name'];
        $totalFee = $selectedCourse['rate'] * (int) $values['days'];
    }
}

function e(string $text): string
{
    return htmlspecialchars($text, ENT_QUOTES | ENT_SUBSTITUTE, 'UTF-8');
}
?>
<!DOCTYPE html>
<html lang="th">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1">
    <title>ลงทะเบียนเข้าร่วมกิจกรรมอบรม</title>
    <link rel="stylesheet" href="assets/style.css">
</head>
<body>
<main>
    <h1>ลงทะเบียนเข้าร่วมกิจกรรมอบรม</h1>

    <?php if ($isPost && !$isValid) { ?>
        <p class="error-banner">กรุณาแก้ไขข้อมูลที่ไม่ถูกต้อง</p>
    <?php } ?>

    <?php if ($isValid) { ?>
        <section class="notice">
            <h2>ข้อมูลลงทะเบียนผ่านการตรวจสอบ</h2>
            <table class="result-table">
                <tr>
                    <th>รหัสผู้สมัคร</th>
                    <td><?php echo e($values['applicant_code']); ?></td>
                </tr>
                <tr>
                    <th>ชื่อ-นามสกุล</th>
                    <td><?php echo e($values['full_name']); ?></td>
                </tr>
                <tr>
                    <th>อีเมล</th>
                    <td><?php echo e($values['email']); ?></td>
                </tr>
                <tr>
                    <th>หลักสูตร</th>
                    <td><?php echo e($selectedCourseName); ?></td>
                </tr>
                <tr>
                    <th>จำนวนวัน</th>
                    <td><?php echo e($values['days']); ?> วัน</td>
                </tr>
                <tr>
                    <th>ค่าลงทะเบียนทั้งหมด</th>
                    <td><?php echo e(number_format($totalFee, 2)); ?> บาท</td>
                </tr>
            </table>
        </section>
    <?php } ?>

    <form action="index.php" method="post" novalidate>
        <label for="applicant_code">รหัสผู้สมัคร</label>
        <input type="text"
               id="applicant_code"
               name="applicant_code"
               placeholder="เช่น TR001"
               value="<?php echo e($values['applicant_code']); ?>">
        <?php if (isset($errors['applicant_code'])) { ?>
            <p class="error"><?php echo e($errors['applicant_code']); ?></p>
        <?php } ?>

        <label for="full_name">ชื่อ-นามสกุล</label>
        <input type="text"
               id="full_name"
               name="full_name"
               value="<?php echo e($values['full_name']); ?>">
        <?php if (isset($errors['full_name'])) { ?>
            <p class="error"><?php echo e($errors['full_name']); ?></p>
        <?php } ?>

        <label for="email">อีเมล</label>
        <input type="email"
               id="email"
               name="email"
               placeholder="example@email.com"
               value="<?php echo e($values['email']); ?>">
        <?php if (isset($errors['email'])) { ?>
            <p class="error"><?php echo e($errors['email']); ?></p>
        <?php } ?>

        <label for="course">หลักสูตรอบรม</label>
        <select id="course" name="course">
            <option value="">-- เลือกหลักสูตร --</option>
            <?php foreach ($courses as $key => $course) { ?>
                <option value="<?php echo e($key); ?>" <?php if ($values['course'] === $key) { echo 'selected'; } ?>>
                    <?php echo e($course['name']); ?>
                </option>
            <?php } ?>
        </select>
        <?php if (isset($errors['course'])) { ?>
            <p class="error"><?php echo e($errors['course']); ?></p>
        <?php } ?>

        <label for="days">จำนวนวันที่อบรม</label>
        <input type="text"
               id="days"
               name="days"
               inputmode="numeric"
               placeholder="1-3 วัน"
               value="<?php echo e($values['days']); ?>">
        <?php if (isset($errors['days'])) { ?>
            <p class="error"><?php echo e($errors['days']); ?></p>
        <?php } ?>

        <button type="submit">ลงทะเบียน</button>
    </form>
</main>
</body>
</html>