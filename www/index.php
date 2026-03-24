<?php

require 'vendor/autoload.php';

use App\Database;


$db = new Database();

echo "=== БАНКОВСКАЯ СИСТЕМА === ";


echo "Создание счетов...";
$db->createAccount(1, 'Иван Петров', 10000);
$db->createAccount(2, 'Мария Сидорова', 5000);
$db->createAccount(3, 'Алексей Иванов', 7500);
echo "Счета созданы";


echo "Список всех счетов";
echo $db->getAllAccounts();



echo "Выполнение транзакций:";

$result1 = $db->transfer(1, 2, 1500);
echo "Транзакция 1: " . $result1['message'] . " (ID: {$result1['transaction_id']})";


$result2 = $db->transfer(2, 3, 2000);
echo "Транзакция 2: " . $result2['message'] . " (ID: {$result2['transaction_id']})";

$result3 = $db->transfer(3, 1, 10000);
echo "Транзакция 3: " . $result3['message'] . " ";


echo "Обновленные балансы:";
echo "Счет 1 (Иван): " . $db->getBalance(1) . " руб. ";
echo "Счет 2 (Мария): " . $db->getBalance(2) . " руб. ";
echo "Счет 3 (Алексей): " . $db->getBalance(3) . " руб. ";



echo "История транзакций для счета 1 (Иван):";
echo $db->getTransactionHistory(1);

// Показываем статистику
echo "Статистика транзакций:";
echo $db->getStatistics();