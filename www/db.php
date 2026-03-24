<?php

namespace App;

use App\ClickhouseExample;

class Database
{
    private $clickhouse;
    
    public function __construct()
    {
        $this->clickhouse = new ClickhouseExample();
        $this->initTables();
    }
    

    private function initTables()
    {
        $this->clickhouse->query("
            CREATE TABLE IF NOT EXISTS accounts (
                account_id UInt32,
                user_name String,
                balance Decimal(15, 2),
                created_at DateTime DEFAULT now()
            ) ENGINE = MergeTree()
            ORDER BY account_id
        ");
        
        $this->clickhouse->query("
            CREATE TABLE IF NOT EXISTS transactions (
                transaction_id UInt32,
                from_account UInt32,
                to_account UInt32,
                amount Decimal(15, 2),
                status String,
                created_at DateTime DEFAULT now()
            ) ENGINE = MergeTree()
            ORDER BY transaction_id
        ");
    }
    
    public function createAccount($accountId, $userName, $initialBalance = 0)
    {
        $sql = "INSERT INTO accounts (account_id, user_name, balance) 
                VALUES ({$accountId}, '{$userName}', {$initialBalance})";
        return $this->clickhouse->query($sql);
    }
    

    public function getBalance($accountId)
    {
        $sql = "SELECT balance FROM accounts WHERE account_id = {$accountId}";
        $result = $this->clickhouse->query($sql);
        return trim($result);
    }
    

    public function accountExists($accountId)
    {
        $sql = "SELECT count() FROM accounts WHERE account_id = {$accountId}";
        $result = $this->clickhouse->query($sql);
        return trim($result) > 0;
    }
    

    public function transfer($fromAccount, $toAccount, $amount, $transactionId = null)
    {
        if (!$transactionId) {
            $transactionId = time() . rand(1000, 9999);
        }
        
        try {
            if (!$this->accountExists($fromAccount)) {
                throw new \Exception("Счет отправителя не найден");
            }
            
            if (!$this->accountExists($toAccount)) {
                throw new \Exception("Счет получателя не найден");
            }
            
            $currentBalance = $this->getBalance($fromAccount);
            
            if ($currentBalance < $amount) {
                throw new \Exception("Недостаточно средств на счете");
            }
            
            $sql = "INSERT INTO transactions (transaction_id, from_account, to_account, amount, status) 
                    VALUES ({$transactionId}, {$fromAccount}, {$toAccount}, {$amount}, 'pending')";
            $this->clickhouse->query($sql);
            

            $newFromBalance = $currentBalance - $amount;
            $sql = "ALTER TABLE accounts UPDATE balance = {$newFromBalance} 
                    WHERE account_id = {$fromAccount}";
            $this->clickhouse->query($sql);
            

            $toBalance = $this->getBalance($toAccount);
            $newToBalance = $toBalance + $amount;
            $sql = "ALTER TABLE accounts UPDATE balance = {$newToBalance} 
                    WHERE account_id = {$toAccount}";
            $this->clickhouse->query($sql);
            
            $sql = "ALTER TABLE transactions UPDATE status = 'completed' 
                    WHERE transaction_id = {$transactionId}";
            $this->clickhouse->query($sql);
            
            return [
                'success' => true,
                'transaction_id' => $transactionId,
                'message' => 'Транзакция успешно выполнена'
            ];
            
        } catch (\Exception $e) {
            if (isset($transactionId)) {
                $sql = "ALTER TABLE transactions UPDATE status = 'failed' 
                        WHERE transaction_id = {$transactionId}";
                $this->clickhouse->query($sql);
            }
            
            return [
                'success' => false,
                'transaction_id' => $transactionId ?? null,
                'message' => $e->getMessage()
            ];
        }
    }
    

    public function getTransactionHistory($accountId)
    {
        $sql = "SELECT * FROM transactions 
                WHERE from_account = {$accountId} OR to_account = {$accountId}
                ORDER BY created_at DESC";
        return $this->clickhouse->query($sql);
    }

    public function getAllAccounts()
    {
        $sql = "SELECT * FROM accounts ORDER BY account_id";
        return $this->clickhouse->query($sql);
    }
    
 
    public function getStatistics()
    {
        $sql = "SELECT 
                    status,
                    count() as count,
                    sum(amount) as total_amount
                FROM transactions 
                GROUP BY status";
        return $this->clickhouse->query($sql);
    }
}