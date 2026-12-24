<?php
ini_set('display_errors', 1);
ini_set('display_startup_errors', 1);
error_reporting(E_ALL);

require 'config.php'; // doit contenir $pdo = new PDO(...)

$teachers_data = [
    ["ABDELADIM Mustapha", 1, 10, 0],
    ["AIT DERNA Abdelwaheb", 1, 2, 4],
    ["ALI MEHIDI Abdelkader", 0, 0, 8],
    ["ALI PACHA ADDA", 2, 3, 0],
    ["BAQUHAIZEL ABDULLAH", 1, 2, 4],
    ["BELALIA DJILALI", 2, 1, 3],
    ["Benali Oussama Medjahed", 4, 1, 0],
    ["Benazzouz Ahlem", 4, 0, 0],
    ["BENCHEHIMA MILOUD", 2, 1, 7],
    ["BENHAMDANE TAHAR", 0, 0, 6],
    ["BENKADA ABDELMOUDJEB", 3, 2, 1],
    ["BENMESSAOUD TAREK", 2, 2, 0],
    ["BETTAHAR Salim", 3, 4, 0],
    ["BOUCHIBA BAHRI", 1, 1, 7],
    ["BOUDGHENE Stambouli", 4, 0, 0],
    ["BOUGHANMI NABIL", 3, 2, 4],
    ["BOUHALISSA LOUBNA", 1, 1, 7],
    ["BREZINI SALAH", 2, 1, 4],
    ["CHERIF NABIL", 1, 0, 7],
    ["CHERIK SAADIA", 0, 6, 0],
    ["DAHMANI MOHAMED", 3, 3, 0],
    ["DAOUD AMINE", 1, 0, 11],
    ["DJELLOUL Mazouz Lakhdar", 1, 3, 7],
    ["DJERROUD SALIMA", 0, 0, 9],
    ["EL MAATI KHADIDJA", 1, 1, 6],
    ["GUERANDI Houari", 0, 0, 7],
    ["HABIB ZAHMANI", 1, 5, 0],
    ["HACHEMI MOHAMED", 2, 1, 2],
    ["HICHEM HADJ BRAHIM ABDERRAHMAEN", 1, 0, 4],
    ["KADDOUR BRAHIM SABRINA", 0, 6, 0],
    ["KADDOUR el Boudaddi Lahouari", 2, 2, 5],
    ["KAROUI Said", 3, 2, 2],
    ["KHARROUBI Larbi", 2, 2, 2],
    ["LAKHDARI FETHI", 0, 2, 4],
    ["LOUKIL Abdelhamid", 1, 1, 5],
    ["MANSOUR", 1, 0, 0],
    ["MAZOUZ Nacéra", 2, 0, 0],
    ["MEBTOUCHE Hanane", 2, 1, 2],
    ["MEKKAKIA Nasr Eddine", 4, 0, 0],
    ["MENAD MERIEM", 3, 3, 0],
    ["MIDOUN ABDELHAMID", 2, 2, 0],
    ["Mme Meddeber", 3, 1, 3],
    ["MOSTARI LATIFA", 2, 1, 2],
    ["MOUHADJER OUSLIM MOHAMED", 3, 1, 4],
    ["RAHMANI Bouabdellah", 1, 0, 6],
    ["SAHARI MOHAMED", 1, 1, 2],
    ["SOUDANI SAID", 1, 1, 2],
    ["TADJI ASMA", 2, 4, 7],
    ["ZAAFRAN AMINE", 2, 1, 3],
    ["ZEGRAR MANSOUR", 1, 1, 3],
    ["ZEKHNINE cherifa", 3, 3, 0],
    ["ZERHOUNI FATIMA", 6, 0, 0],
    ["ZERHOUNI M'HAMED", 0, 3, 3],
    ["ZIGH AHLEM", 3, 1, 0],
    ["ZOUAGUI Tarik", 2, 5, 1]
];

try {
    $pdo->beginTransaction();

    $stmt = $pdo->prepare("
    INSERT INTO teachers (last_name, first_name, cours, td, tp, specialty, email)
    VALUES (?, ?, ?, ?, ?, ?, ?)
    ON CONFLICT (email) 
    DO UPDATE SET
        cours = EXCLUDED.cours,
        td = EXCLUDED.td,
        tp = EXCLUDED.tp,
        last_name = EXCLUDED.last_name,
        first_name = EXCLUDED.first_name,
        specialty = EXCLUDED.specialty
");


    foreach ($teachers_data as $teacher) {
        $nameParts = explode(' ', $teacher[0], 2);
        $lastName = $nameParts[0];
        $firstName = isset($nameParts[1]) ? $nameParts[1] : '';
        $email = strtolower(str_replace(' ', '', $firstName.'.'.$lastName.'@ecole.com'));

        $stmt->execute([
            $lastName,
            $firstName,
            $teacher[1],
            $teacher[2],
            $teacher[3],
            'Informatique',
            $email
        ]);
    }

    $pdo->commit();
    echo "✅ Insertion terminée avec succès (" . count($teachers_data) . " enseignants).";

} catch (PDOException $e) {
    $pdo->rollBack();
    echo "❌ Erreur d'insertion : " . $e->getMessage();
}
