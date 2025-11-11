<?php
/**
 * Sistem Loyalti & Poin dengan CRUD
 * File tunggal dengan sistem penyimpanan data menggunakan JSON
 */

// Sistem otorisasi sederhana
class Auth {
    private $isLoggedIn = false;
    private $userRole = 'user'; // default role
    
    public function __construct() {
        session_start();
        if (isset($_SESSION['logged_in']) && $_SESSION['logged_in'] === true) {
            $this->isLoggedIn = true;
            $this->userRole = $_SESSION['role'] ?? 'user';
        }
    }
    
    public function login($username, $password) {
        // Validasi login sederhana - dalam produksi, gunakan password hashing
        if ($username === 'admin' && $password === 'admin123') {
            $this->isLoggedIn = true;
            $this->userRole = 'admin';
            $_SESSION['logged_in'] = true;
            $_SESSION['role'] = 'admin';
            return true;
        }
        return false;
    }
    
    public function logout() {
        $this->isLoggedIn = false;
        $this->userRole = 'user';
        unset($_SESSION['logged_in']);
        unset($_SESSION['role']);
        session_destroy();
    }
    
    public function isLoggedIn() {
        return $this->isLoggedIn;
    }
    
    public function isAdmin() {
        return $this->isLoggedIn && $this->userRole === 'admin';
    }
    
    public function getUserRole() {
        return $this->userRole;
    }
}

// Sistem penyimpanan data menggunakan JSON
class DataStorage {
    private $dataFile = 'data.json';
    private $data = [];
    
    public function __construct() {
        $this->loadData();
    }
    
    private function loadData() {
        if (file_exists($this->dataFile)) {
            $jsonContent = file_get_contents($this->dataFile);
            $this->data = json_decode($jsonContent, true) ?: [];
        } else {
            // Data awal jika file tidak ada
            $this->data = [
                'customers' => [
                    [
                        'id' => 1,
                        'name' => 'John Doe',
                        'email' => 'john.doe@example.com',
                        'membership_tier' => 'Gold',
                        'total_points' => 2450,
                        'next_reward_threshold' => 3000,
                        'birthday_month' => 5
                    ],
                    [
                        'id' => 2,
                        'name' => 'Jane Smith',
                        'email' => 'jane.smith@example.com',
                        'membership_tier' => 'Silver',
                        'total_points' => 1200,
                        'next_reward_threshold' => 1500,
                        'birthday_month' => 8
                    ]
                ],
                'transactions' => [
                    [
                        'id' => 1,
                        'customer_id' => 1,
                        'date' => '2025-10-12',
                        'store' => 'Grocery Store A',
                        'description' => 'Weekly groceries',
                        'amount' => 120.50,
                        'points_earned' => 120,
                        'status' => 'Completed'
                    ],
                    [
                        'id' => 2,
                        'customer_id' => 1,
                        'date' => '2025-10-10',
                        'store' => 'Electronics Shop',
                        'description' => 'New headphones',
                        'amount' => 350.00,
                        'points_earned' => 350,
                        'status' => 'Completed'
                    ],
                    [
                        'id' => 3,
                        'customer_id' => 2,
                        'date' => '2025-10-08',
                        'store' => 'Clothing Boutique',
                        'description' => 'Winter jacket',
                        'amount' => 85.75,
                        'points_earned' => 85,
                        'status' => 'Completed'
                    ]
                ],
                'vouchers' => [
                    [
                        'id' => 1,
                        'name' => 'Rp10.000 OFF',
                        'points_required' => 1000,
                        'description' => 'Hemat Rp10.000 untuk pembelian Rp50.000 atau lebih',
                        'stores' => ['All Participating Stores'],
                        'active' => true
                    ],
                    [
                        'id' => 2,
                        'name' => '15% OFF',
                        'points_required' => 2500,
                        'description' => 'Enjoy 15% off your entire purchase',
                        'stores' => ['All Participating Stores'],
                        'active' => true
                    ],
                    [
                        'id' => 3,
                        'name' => 'Rp25.000 OFF',
                        'points_required' => 5000,
                        'description' => 'Hemat Rp25.000 untuk pembelian Rp100.000 atau lebih',
                        'stores' => ['Electronics Category'],
                        'active' => true
                    ]
                ],
                'promotions' => [
                    [
                        'id' => 1,
                        'title' => 'Double Points Weekend',
                        'description' => 'Earn double points on all purchases during the upcoming weekend (Oct 18-20).',
                        'valid_from' => '2025-10-18',
                        'valid_to' => '2025-10-20',
                        'eligibility' => ['Gold', 'Platinum'],
                        'active' => true
                    ]
                ],
                'settings' => [
                    'points_per_rupiah' => 1,
                    'current_customer_id' => 1 // ID pelanggan yang sedang login
                ]
            ];
            $this->saveData();
        }
    }
    
    private function saveData() {
        file_put_contents($this->dataFile, json_encode($this->data, JSON_PRETTY_PRINT));
    }
    
    public function ambil($table, $id = null) {
        if ($id === null) {
            return $this->data[$table] ?? [];
        }
        
        foreach ($this->data[$table] as $item) {
            if ($item['id'] == $id) {
                return $item;
            }
        }
        return null;
    }
    
    public function tambah($table, $data) {
        $newId = 1;
        if (!empty($this->data[$table])) {
            $ids = array_column($this->data[$table], 'id');
            $newId = max($ids) + 1;
        }
        
        $data['id'] = $newId;
        $this->data[$table][] = $data;
        $this->saveData();
        return $data;
    }
    
    public function perbarui($table, $id, $data) {
        foreach ($this->data[$table] as $index => $item) {
            if ($item['id'] == $id) {
                $this->data[$table][$index] = array_merge($this->data[$table][$index], $data);
                $this->saveData();
                return $this->data[$table][$index];
            }
        }
        return null;
    }
    
    public function hapus($table, $id) {
        foreach ($this->data[$table] as $index => $item) {
            if ($item['id'] == $id) {
                unset($this->data[$table][$index]);
                $this->data[$table] = array_values($this->data[$table]); // Re-index array
                $this->saveData();
                return true;
            }
        }
        return false;
    }
    
    public function perbaruiPengaturan($data) {
        $this->data['settings'] = array_merge($this->data['settings'], $data);
        $this->saveData();
    }
    
    public function ambilPengaturan() {
        return $this->data['settings'];
    }
    
    public function ambilTransaksiBerdasarkanPelanggan($customerId) {
        return array_filter($this->data['transactions'], function($transaction) use ($customerId) {
            return $transaction['customer_id'] == $customerId;
        });
    }
    
    public function ambilVoucherPelanggan($customerId) {
        $customer = $this->ambil('customers', $customerId);
        $customerPoints = $customer ? $customer['total_points'] : 0;
        
        return array_map(function($voucher) use ($customerPoints) {
            $voucher['can_redeem'] = $customerPoints >= $voucher['points_required'];
            return $voucher;
        }, $this->data['vouchers']);
    }
    
    public function tambahTransaksi($data) {
        $newTransaction = $this->tambah('transactions', $data);
        
        // Update poin pelanggan
        $customer = $this->ambil('customers', $data['customer_id']);
        if ($customer) {
            $this->perbarui('customers', $customer['id'], [
                'total_points' => $customer['total_points'] + $data['points_earned']
            ]);
        }
        
        return $newTransaction;
    }
    
    public function addTransaction($data) {
        return $this->tambahTransaksi($data);
    }
    
    public function tukarVoucher($customerId, $voucherId) {
        $customer = $this->ambil('customers', $customerId);
        $voucher = $this->ambil('vouchers', $voucherId);
        
        if (!$customer || !$voucher || !$voucher['active']) {
            return ['success' => false, 'message' => 'Pelanggan atau voucher tidak valid'];
        }
        
        if ($customer['total_points'] < $voucher['points_required']) {
            return ['success' => false, 'message' => 'Poin tidak mencukupi'];
        }
        
        // Kurangi poin pelanggan
        $this->perbarui('customers', $customerId, [
            'total_points' => $customer['total_points'] - $voucher['points_required']
        ]);
        
        // Tambahkan ke riwayat penukaran (sebagai transaksi)
        $this->tambah('transactions', [
            'customer_id' => $customerId,
            'date' => date('Y-m-d'),
            'store' => 'Penukaran Voucher',
            'description' => 'Ditukar: ' . $voucher['name'],
            'amount' => 0,
            'points_earned' => -$voucher['points_required'],
            'status' => 'Ditukarkan'
        ]);
        
        return [
            'success' => true,
            'message' => 'Voucher ' . $voucher['name'] . ' berhasil ditukarkan!',
            'points_used' => $voucher['points_required']
        ];
    }
}

// Kelas sistem loyalti
class LoyaltySystem {
    private $dataStorage;
    
    public function __construct() {
        $this->dataStorage = new DataStorage();
    }
    
    public function pelangganSaatIni() {
        $settings = $this->dataStorage->ambilPengaturan();
        return $this->dataStorage->ambil('customers', $settings['current_customer_id']);
    }
    
    public function dataPelanggan() {
        return $this->pelangganSaatIni();
    }
    
    public function saldoPoin() {
        $customer = $this->pelangganSaatIni();
        return $customer ? $customer['total_points'] : 0;
    }
    
    public function tingkatKeanggotaan() {
        $customer = $this->pelangganSaatIni();
        return $customer ? $customer['membership_tier'] : 'Bronze';
    }
    
    public function poinHinggaHadiahBerikutnya() {
        $customer = $this->pelangganSaatIni();
        return $customer ? $customer['next_reward_threshold'] - $customer['total_points'] : 0;
    }
    
    public function transaksiTerbaru($limit = 5) {
        $customer = $this->pelangganSaatIni();
        $transactions = $this->dataStorage->ambilTransaksiBerdasarkanPelanggan($customer['id']);
        
        // Urutkan berdasarkan tanggal terbaru
        usort($transactions, function($a, $b) {
            return strtotime($b['date']) - strtotime($a['date']);
        });
        
        return array_slice($transactions, 0, $limit);
    }
    
    public function transaksiPelangganSaatIni() {
        $customer = $this->pelangganSaatIni();
        return $this->dataStorage->ambilTransaksiBerdasarkanPelanggan($customer['id']);
    }
    
    public function voucherTersediaUntukPengguna() {
        $customer = $this->pelangganSaatIni();
        return $this->dataStorage->ambilVoucherPelanggan($customer['id']);
    }
    
    public function riwayatPenukaran() {
        $customer = $this->pelangganSaatIni();
        $transactions = $this->dataStorage->ambilTransaksiBerdasarkanPelanggan($customer['id']);
        
        return array_filter($transactions, function($transaction) {
            return $transaction['status'] === 'Ditukarkan';
        });
    }
    
    public function promosiAktif() {
        $customer = $this->pelangganSaatIni();
        $promotions = $this->dataStorage->ambil('promotions');
        $now = new DateTime();
        
        return array_filter($promotions, function($promo) use ($now, $customer) {
            if (!$promo['active']) {
                return false;
            }
            
            $validFrom = new DateTime($promo['valid_from']);
            $validTo = new DateTime($promo['valid_to']);
            
            $isEligible = in_array($customer['membership_tier'], $promo['eligibility']) || 
                         $promo['eligibility'][0] === 'All';
            
            return $now >= $validFrom && $now <= $validTo && $isEligible;
        });
    }
    
    public function promosiMendatang() {
        $promotions = $this->dataStorage->ambil('promotions');
        $now = new DateTime();
        
        return array_filter($promotions, function($promo) use ($now) {
            if (!$promo['active']) {
                return false;
            }
            
            $validFrom = new DateTime($promo['valid_from']);
            
            return $validFrom > $now;
        });
    }
    
    public function ringkasanPenghematan() {
        $customer = $this->pelangganSaatIni();
        $transactions = $this->dataStorage->ambilTransaksiBerdasarkanPelanggan($customer['id']);
        
        $totalSavings = 0;
        $vouchersRedeemed = 0;
        $totalAmount = 0;
        
        foreach ($transactions as $transaction) {
            if ($transaction['status'] === 'Ditukarkan') {
                $vouchersRedeemed++;
                $totalSavings += abs($transaction['points_earned']) / 100; // Asumsi 100 poin = Rp1
            } else {
                $totalAmount += $transaction['amount'];
            }
        }
        
        $savingsRate = $totalAmount > 0 ? ($totalSavings / $totalAmount) * 100 : 0;
        $avgSavingsPerTrip = count($transactions) > 0 ? $totalSavings / count($transactions) : 0;
        
        return [
            'total_savings' => $totalSavings,
            'vouchers_redeemed' => $vouchersRedeemed,
            'avg_savings_per_trip' => $avgSavingsPerTrip,
            'savings_rate' => $savingsRate
        ];
    }
    
    public function penghematanBulanan() {
        $customer = $this->pelangganSaatIni();
        $transactions = $this->dataStorage->ambilTransaksiBerdasarkanPelanggan($customer['id']);
        
        $monthlyData = [];
        foreach ($transactions as $transaction) {
            if ($transaction['status'] === 'Ditukarkan') {
                $month = date('F Y', strtotime($transaction['date']));
                if (!isset($monthlyData[$month])) {
                    $monthlyData[$month] = 0;
                }
                $monthlyData[$month] += abs($transaction['points_earned']) / 100; // Asumsi 100 poin = Rp1
            }
        }
        
        $result = [];
        foreach ($monthlyData as $month => $savings) {
            $result[] = [
                'month' => $month,
                'savings' => $savings
            ];
        }
        
        return $result;
    }
    
    public function tokoBerpartisipasi() {
        $transactions = $this->dataStorage->ambil('transactions');
        $stores = [];
        
        foreach ($transactions as $transaction) {
            if (!in_array($transaction['store'], $stores)) {
                $stores[] = $transaction['store'];
            }
        }
        
        // Hanya ambil toko unik
        $uniqueStores = [];
        $storeNames = array_unique($stores);
        
        foreach ($storeNames as $index => $name) {
            $uniqueStores[] = [
                'id' => $index + 1,
                'name' => $name
            ];
        }
        
        return $uniqueStores;
    }
    
    public function ringkasanTransaksiPelanggan($customerId) {
        $transactions = $this->dataStorage->ambilTransaksiBerdasarkanPelanggan($customerId);
        $totalSpent = 0;
        $totalTransactions = count($transactions);
        
        foreach ($transactions as $transaction) {
            $totalSpent += $transaction['amount'];
        }
        
        return [
            'total_transactions' => $totalTransactions,
            'total_spent' => $totalSpent
        ];
    }
    
    // Operasi CRUD
    public function tambahPelanggan($data) {
        return $this->dataStorage->tambah('customers', $data);
    }
    
    public function perbaruiPelanggan($id, $data) {
        return $this->dataStorage->perbarui('customers', $id, $data);
    }
    
    public function hapusPelanggan($id) {
        return $this->dataStorage->hapus('customers', $id);
    }
    
    public function tambahTransaksi($data) {
        return $this->dataStorage->tambahTransaksi($data);
    }
    
    public function perbaruiTransaksi($id, $data) {
        return $this->dataStorage->perbarui('transactions', $id, $data);
    }
    
    public function hapusTransaksi($id) {
        return $this->dataStorage->hapus('transactions', $id);
    }
    
    public function tambahVoucher($data) {
        return $this->dataStorage->tambah('vouchers', $data);
    }
    
    public function perbaruiVoucher($id, $data) {
        return $this->dataStorage->perbarui('vouchers', $id, $data);
    }
    
    public function hapusVoucher($id) {
        return $this->dataStorage->hapus('vouchers', $id);
    }

    public function tukarVoucher($voucherId) {
        $customer = $this->pelangganSaatIni();
        return $this->dataStorage->tukarVoucher($customer['id'], $voucherId);
    }
    
    // Fungsi baru untuk mendapatkan semua pelanggan
    public function semuaPelanggan() {
        return $this->dataStorage->ambil('customers');
    }
    
    // Fungsi baru untuk mendapatkan semua transaksi
    public function semuaTransaksi() {
        return $this->dataStorage->ambil('transactions');
    }
    
    // Fungsi baru untuk mendapatkan semua voucher
    public function semuaVoucher() {
        return $this->dataStorage->ambil('vouchers');
    }
    
    // Fungsi untuk mengganti pelanggan saat ini
    public function gantiPelanggan($id) {
        $this->dataStorage->perbaruiPengaturan(['current_customer_id' => $id]);
    }
}

// Handle form submissions
$auth = new Auth();
$loyaltySystem = new LoyaltySystem();

// Handle login/logoff
if (isset($_POST['action']) && $_POST['action'] === 'login') {
    $username = $_POST['username'];
    $password = $_POST['password'];
    
    if ($auth->login($username, $password)) {
        header("Location: " . $_SERVER['PHP_SELF']);
        exit();
    } else {
        $message = "Login gagal. Username atau password salah.";
    }
} elseif (isset($_POST['action']) && $_POST['action'] === 'logout') {
    $auth->logout();
    header("Location: " . $_SERVER['PHP_SELF']);
    exit();
}

// Handle customer form submission (only for admin)
if ($_POST && isset($_POST['action']) && $auth->isLoggedIn()) {
    switch ($_POST['action']) {
        case 'add_customer':
            if ($auth->isAdmin()) {
                $loyaltySystem->tambahPelanggan([
                    'name' => $_POST['name'],
                    'email' => $_POST['email'],
                    'membership_tier' => $_POST['membership_tier'],
                    'total_points' => $_POST['total_points'] ?? 0,
                    'next_reward_threshold' => $_POST['next_reward_threshold'] ?? 1000,
                    'birthday_month' => $_POST['birthday_month'] ?? 1
                ]);
            } else {
                $message = "Akses ditolak. Hanya admin yang dapat menambah pelanggan.";
            }
            break;
            
        case 'add_transaction':
            $loyaltySystem->tambahTransaksi([
                'customer_id' => $_POST['customer_id'],
                'date' => $_POST['date'],
                'store' => $_POST['store'],
                'description' => $_POST['description'],
                'amount' => $_POST['amount'],
                'points_earned' => $_POST['points_earned'],
                'status' => 'Completed'
            ]);
            break;
            
        case 'add_voucher':
            if ($auth->isAdmin()) {
                $loyaltySystem->tambahVoucher([
                    'name' => $_POST['name'],
                    'points_required' => $_POST['points_required'],
                    'description' => $_POST['description'],
                    'stores' => explode(',', $_POST['stores']),
                    'active' => true
                ]);
            } else {
                $message = "Akses ditolak. Hanya admin yang dapat menambah voucher.";
            }
            break;
            
        case 'redeem_voucher':
            $result = $loyaltySystem->tukarVoucher($_POST['voucher_id']);
            $message = $result['message'];
            break;
            
        case 'switch_customer':
            $loyaltySystem->gantiPelanggan($_POST['customer_id']);
            break;
            
        case 'delete_voucher':
            if ($auth->isAdmin()) {
                $voucherId = $_POST['voucher_id'];
                $result = $loyaltySystem->hapusVoucher($voucherId);
                if ($result) {
                    $message = "Voucher berhasil dihapus";
                } else {
                    $message = "Gagal menghapus voucher";
                }
            } else {
                $message = "Akses ditolak. Hanya admin yang dapat menghapus voucher.";
            }
            break;
    }
    // Refresh page after form submission
    header("Location: " . $_SERVER['PHP_SELF']);
    exit();
}

// Get data for display
$customerData = $loyaltySystem->dataPelanggan();
$pointsBalance = $loyaltySystem->saldoPoin();
$membershipTier = $loyaltySystem->tingkatKeanggotaan();
$pointsToNextReward = $loyaltySystem->poinHinggaHadiahBerikutnya();

$recentTransactions = $loyaltySystem->transaksiTerbaru(5);
$availableVouchers = $loyaltySystem->voucherTersediaUntukPengguna();
$redemptionHistory = $loyaltySystem->riwayatPenukaran();
$activePromotions = $loyaltySystem->promosiAktif();
$upcomingPromotions = $loyaltySystem->promosiMendatang();
$savingsSummary = $loyaltySystem->ringkasanPenghematan();
$monthlySavings = $loyaltySystem->penghematanBulanan();
$participatingStores = $loyaltySystem->tokoBerpartisipasi();
$customerSummary = $loyaltySystem->ringkasanTransaksiPelanggan($customerData['id']);

// Data untuk tampilan semua pelanggan, transaksi, dan voucher
$allCustomers = $loyaltySystem->semuaPelanggan();
$allTransactions = $loyaltySystem->semuaTransaksi();
$allVouchers = $loyaltySystem->semuaVoucher();
?>

<!DOCTYPE html>
<html lang="en">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title>Sistem Loyalti CRUD</title>
    <style>
        * {
            margin: 0;
            padding: 0;
            box-sizing: border-box;
        }

        body {
            font-family: 'Segoe UI', Tahoma, Geneva, Verdana, sans-serif;
            background-color: #f8f9fa;
            color: #333;
            line-height: 1.6;
        }

        .container {
            max-width: 1200px;
            margin: 0 auto;
            padding: 20px;
        }

        .header {
            background-color: #2c3e50;
            color: white;
            padding: 15px 0;
            text-align: center;
            margin-bottom: 30px;
        }

        .header h1 {
            font-size: 1.8rem;
        }

        .stats-container {
            display: grid;
            grid-template-columns: repeat(auto-fit, minmax(200px, 1fr));
            gap: 15px;
            margin-bottom: 30px;
        }

        .stat-card {
            background: white;
            border-radius: 8px;
            box-shadow: 0 2px 10px rgba(0,0,0,0.05);
            padding: 15px;
            text-align: center;
        }

        .stat-value {
            font-size: 1.5rem;
            font-weight: 700;
            color: #3498db;
            margin: 5px 0;
        }

        .stat-label {
            color: #7f8c8d;
            font-size: 0.9rem;
        }

        .card {
            background-color: white;
            border-radius: 8px;
            box-shadow: 0 2px 10px rgba(0,0,0,0.05);
            padding: 20px;
            margin-bottom: 20px;
        }

        .card-title {
            font-size: 1.3rem;
            color: #2c3e50;
            margin: 0 0 15px 0;
            padding-bottom: 10px;
            border-bottom: 1px solid #eee;
        }

        table {
            width: 100%;
            border-collapse: collapse;
            margin-top: 10px;
        }

        table th, table td {
            padding: 10px;
            text-align: left;
            border-bottom: 1px solid #eee;
        }

        table th {
            background-color: #f8f9fa;
            font-weight: 600;
        }

        .voucher-card {
            border: 1px solid #eee;
            border-radius: 8px;
            padding: 15px;
            margin-bottom: 10px;
            background-color: #f9f9f9;
        }

        .badge {
            display: inline-block;
            padding: 4px 8px;
            border-radius: 12px;
            font-size: 0.8rem;
            font-weight: 500;
        }

        .badge-warning {
            background-color: #fff3cd;
            color: #856404;
        }

        .badge-success {
            background-color: #d4edda;
            color: #155724;
        }

        .btn {
            display: inline-block;
            padding: 8px 15px;
            background-color: #3498db;
            color: white;
            text-decoration: none;
            border-radius: 4px;
            border: none;
            cursor: pointer;
            font-size: 0.9rem;
            transition: background-color 0.3s ease;
            margin: 2px;
        }

        .btn:hover {
            background-color: #2980b9;
        }

        .btn:disabled {
            background-color: #95a5a6;
            cursor: not-allowed;
        }

        .btn-danger {
            background-color: #e74c3c;
        }

        .btn-danger:hover {
            background-color: #c0392b;
        }

        .btn-success {
            background-color: #2ecc71;
        }

        .btn-success:hover {
            background-color: #27ae60;
        }

        .promo-card {
            border-left: 4px solid #3498db;
            padding: 15px;
            margin-bottom: 10px;
            background-color: #f8f9fa;
        }

        .form-container {
            background-color: white;
            border-radius: 8px;
            box-shadow: 0 2px 10px rgba(0,0,0,0.05);
            padding: 20px;
            margin: 20px 0;
        }

        .form-group {
            margin-bottom: 15px;
        }

        .form-group label {
            display: block;
            margin-bottom: 5px;
            font-weight: 500;
        }

        .form-group input, .form-group select, .form-group textarea {
            width: 100%;
            padding: 8px 12px;
            border: 1px solid #ddd;
            border-radius: 4px;
            font-size: 1rem;
        }

        .form-group input:focus, .form-group select:focus, .form-group textarea:focus {
            outline: none;
            border-color: #3498db;
            box-shadow: 0 0 0 2px rgba(52, 152, 219, 0.2);
        }

        .tabs {
            display: flex;
            flex-wrap: wrap;
            margin-bottom: 20px;
            border-bottom: 1px solid #ddd;
        }

        .tab {
            padding: 10px 20px;
            cursor: pointer;
            background-color: #f1f1f1;
            border: 1px solid #ddd;
            border-bottom: none;
            border-radius: 5px 5px 0 0;
            margin-right: 5px;
            margin-bottom: 5px;
        }

        .tab.active {
            background-color: white;
            border-bottom: 1px solid white;
            margin-bottom: -1px;
            font-weight: bold;
        }

        .tab-content {
            display: none;
        }

        .tab-content.active {
            display: block;
        }

        .login-form {
            background-color: white;
            border-radius: 8px;
            box-shadow: 0 2px 10px rgba(0,0,0,0.05);
            padding: 20px;
            margin: 20px auto;
            max-width: 400px;
            text-align: center;
        }

        .login-form .form-group {
            margin-bottom: 15px;
        }

        .login-form input {
            width: 100%;
            padding: 10px;
            margin-bottom: 10px;
            border: 1px solid #ddd;
            border-radius: 4px;
        }

        .role-indicator {
            position: absolute;
            top: 10px;
            right: 20px;
            font-size: 0.9rem;
            color: white;
        }

        .role-indicator.admin {
            background-color: #e74c3c;
            padding: 5px 10px;
            border-radius: 4px;
        }

        .role-indicator.user {
            background-color: #3498db;
            padding: 5px 10px;
            border-radius: 4px;
        }

        @media (max-width: 768px) {
            .container {
                padding: 10px;
            }
            
            .stats-container {
                grid-template-columns: 1fr;
            }
            
            .tabs {
                flex-direction: column;
            }
            
            .tab {
                border-radius: 0;
                border-bottom: 1px solid #ddd;
                margin-right: 0;
            }
            
            .role-indicator {
                position: static;
                margin-bottom: 10px;
                display: inline-block;
            }
        }
    </style>
</head>
<body>
    <div class="header">
        <h1>Sistem Loyalti CRUD</h1>
        <?php if ($auth->isLoggedIn()): ?>
            <div class="role-indicator <?php echo $auth->isAdmin() ? 'admin' : 'user'; ?>">
                <?php echo $auth->isAdmin() ? 'Admin' : 'Pengguna'; ?>
            </div>
            <p>Selamat datang, <?php echo $customerData['name']; ?> (Pelanggan saat ini)</p>
            <form method="post" style="display: inline;">
                <input type="hidden" name="action" value="logout">
                <button type="submit" class="btn btn-danger">Logout</button>
            </form>
        <?php else: ?>
            <p>Silakan login untuk akses penuh</p>
        <?php endif; ?>
    </div>

    <?php if (!$auth->isLoggedIn()): ?>
    <div class="login-form">
        <h2>Login Admin</h2>
        <form method="post">
            <input type="hidden" name="action" value="login">
            <div class="form-group">
                <input type="text" name="username" placeholder="Username" required>
            </div>
            <div class="form-group">
                <input type="password" name="password" placeholder="Password" required>
            </div>
            <button type="submit" class="btn btn-success">Login</button>
        </form>
        <p><small>Gunakan username: admin, password: admin123</small></p>
        <?php if (isset($message) && strpos($message, 'Login') !== false): ?>
        <p style="color: red;"><?php echo $message; ?></p>
        <?php endif; ?>
    </div>
    <?php endif; ?>

    <div class="container">
        <!-- Tabs untuk CRUD -->
        <div class="tabs">
            <div class="tab active" onclick="showTab('dashboard')">Dashboard</div>
            <?php if ($auth->isAdmin()): ?>
            <div class="tab" onclick="showTab('add-customer')">Tambah Pelanggan</div>
            <div class="tab" onclick="showTab('add-voucher')">Tambah Voucher</div>
            <?php endif; ?>
            <div class="tab" onclick="showTab('add-transaction')">Tambah Transaksi</div>
            <div class="tab" onclick="showTab('all-customers')">Semua Pelanggan</div>
            <div class="tab" onclick="showTab('all-transactions')">Semua Transaksi</div>
            <div class="tab" onclick="showTab('all-vouchers')">Semua Voucher</div>
        </div>

        <!-- Konten Tab Dashboard -->
        <div id="dashboard" class="tab-content active">
            <!-- Statistik Dasar -->
            <div class="stats-container">
                <div class="stat-card">
                    <div class="stat-value"><?php echo number_format($pointsBalance); ?></div>
                    <div class="stat-label">Total Poin</div>
                </div>
                <div class="stat-card">
                    <div class="stat-value"><?php echo $membershipTier; ?></div>
                    <div class="stat-label">Status Keanggotaan</div>
                </div>
                <div class="stat-card">
                    <div class="stat-value"><?php echo $customerSummary['total_transactions']; ?></div>
                    <div class="stat-label">Total Transaksi</div>
                </div>
                <div class="stat-card">
                    <div class="stat-value"><?php echo count($availableVouchers); ?></div>
                    <div class="stat-label">Voucher Tersedia</div>
                </div>
            </div>

            <!-- Transaksi Terbaru -->
            <div class="card">
                <h2 class="card-title">Transaksi Terbaru</h2>
                <table>
                    <thead>
                        <tr>
                            <th>Tanggal</th>
                            <th>Toko</th>
                            <th>Deskripsi</th>
                            <th>Jumlah</th>
                            <th>Poin</th>
                        </tr>
                    </thead>
                    <tbody>
                        <?php foreach($recentTransactions as $transaction): ?>
                        <tr>
                            <td><?php echo $transaction['date']; ?></td>
                            <td><?php echo $transaction['store']; ?></td>
                            <td><?php echo $transaction['description']; ?></td>
                            <td>Rp<?php echo number_format($transaction['amount'], 2); ?></td>
                            <td>+<?php echo $transaction['points_earned']; ?></td>
                        </tr>
                        <?php endforeach; ?>
                    </tbody>
                </table>
            </div>

            <!-- Voucher Tersedia -->
            <div class="card">
                <h2 class="card-title">Voucher Tersedia</h2>
                <?php foreach($availableVouchers as $voucher): ?>
                <div class="voucher-card">
                    <h3><?php echo $voucher['name']; ?></h3>
                    <p><?php echo $voucher['description']; ?></p>
                    <div style="display: flex; justify-content: space-between; align-items: center; margin-top: 10px;">
                        <span class="badge <?php echo $voucher['can_redeem'] ? 'badge-success' : 'badge-warning'; ?>">
                            <?php echo $voucher['points_required']; ?> poin
                        </span>
                        <div>
                            <?php if ($auth->isAdmin()): ?>
                            <form method="post" style="display: inline;" onsubmit="return confirm('Anda yakin ingin menghapus voucher ini?')">
                                <input type="hidden" name="action" value="delete_voucher">
                                <input type="hidden" name="voucher_id" value="<?php echo $voucher['id']; ?>">
                                <button type="submit" class="btn btn-danger">Hapus</button>
                            </form>
                            <?php endif; ?>
                            <form method="post" style="display: inline; margin-left: 5px;">
                                <input type="hidden" name="action" value="redeem_voucher">
                                <input type="hidden" name="voucher_id" value="<?php echo $voucher['id']; ?>">
                                <button type="submit" class="btn" <?php echo !$voucher['can_redeem'] ? 'disabled' : ''; ?>>
                                    <?php echo $voucher['can_redeem'] ? 'Tukar' : 'Poin Tidak Cukup'; ?>
                                </button>
                            </form>
                        </div>
                    </div>
                </div>
                <?php endforeach; ?>
            </div>

            <!-- Promo Aktif -->
            <div class="card">
                <h2 class="card-title">Promo Aktif</h2>
                <?php if(empty($activePromotions)): ?>
                <p>Saat ini tidak ada promo aktif.</p>
                <?php else: ?>
                <?php foreach($activePromotions as $promo): ?>
                <div class="promo-card">
                    <h3><?php echo $promo['title']; ?></h3>
                    <p><?php echo $promo['description']; ?></p>
                    <p><small>Berlaku: <?php echo $promo['valid_from']; ?> - <?php echo $promo['valid_to']; ?></small></p>
                </div>
                <?php endforeach; ?>
                <?php endif; ?>
            </div>

            <!-- Ringkasan Penghematan -->
            <div class="card">
                <h2 class="card-title">Ringkasan Penghematan</h2>
                <div style="display: grid; grid-template-columns: repeat(auto-fit, minmax(200px, 1fr)); gap: 15px;">
                    <div class="stat-card">
                        <div class="stat-value">Rp<?php echo number_format($savingsSummary['total_savings'], 2); ?></div>
                        <div class="stat-label">Total Hemat</div>
                    </div>
                    <div class="stat-card">
                        <div class="stat-value"><?php echo $savingsSummary['vouchers_redeemed']; ?></div>
                        <div class="stat-label">Voucher Ditukarkan</div>
                    </div>
                    <div class="stat-card">
                        <div class="stat-value"><?php echo number_format($savingsSummary['savings_rate'], 2); ?>%</div>
                        <div class="stat-label">Tingkat Penghematan</div>
                    </div>
                </div>
            </div>

            <!-- Informasi Toko -->
            <div class="card">
                <h2 class="card-title">Toko yang Berpartisipasi</h2>
                <p>Belanja di toko-toko berikut untuk mendapatkan dan menukarkan poin:</p>
                <div style="display: flex; flex-wrap: wrap; gap: 10px; margin-top: 10px;">
                    <?php foreach($participatingStores as $store): ?>
                    <span class="badge badge-success"><?php echo $store['name']; ?></span>
                    <?php endforeach; ?>
                </div>
            </div>
        </div>

        <!-- Form Tambah Pelanggan -->
        <div id="add-customer" class="tab-content">
            <div class="form-container">
                <h2 class="card-title">Tambah Pelanggan Baru</h2>
                <form method="post">
                    <input type="hidden" name="action" value="add_customer">
                    <div class="form-group">
                        <label>Nama:</label>
                        <input type="text" name="name" required>
                    </div>
                    <div class="form-group">
                        <label>Email:</label>
                        <input type="email" name="email" required>
                    </div>
                    <div class="form-group">
                        <label>Keanggotaan:</label>
                        <select name="membership_tier">
                            <option value="Bronze">Bronze</option>
                            <option value="Silver">Silver</option>
                            <option value="Gold">Gold</option>
                            <option value="Platinum">Platinum</option>
                        </select>
                    </div>
                    <div class="form-group">
                        <label>Total Poin:</label>
                        <input type="number" name="total_points" value="0">
                    </div>
                    <div class="form-group">
                        <label>Threshold Hadiah Berikutnya:</label>
                        <input type="number" name="next_reward_threshold" value="1000">
                    </div>
                    <div class="form-group">
                        <label>Bulan Ultah:</label>
                        <select name="birthday_month">
                            <?php for ($i = 1; $i <= 12; $i++): ?>
                            <option value="<?php echo $i; ?>"><?php echo date('F', mktime(0, 0, 0, $i, 1)); ?></option>
                            <?php endfor; ?>
                        </select>
                    </div>
                    <button type="submit" class="btn btn-success">Tambah Pelanggan</button>
                </form>
            </div>
        </div>

        <!-- Form Tambah Transaksi -->
        <div id="add-transaction" class="tab-content">
            <div class="form-container">
                <h2 class="card-title">Tambah Transaksi Baru</h2>
                <form method="post">
                    <input type="hidden" name="action" value="add_transaction">
                    <div class="form-group">
                        <label>ID Pelanggan:</label>
                        <input type="number" name="customer_id" value="<?php echo $customerData['id']; ?>" required>
                    </div>
                    <div class="form-group">
                        <label>Tanggal:</label>
                        <input type="date" name="date" value="<?php echo date('Y-m-d'); ?>" required>
                    </div>
                    <div class="form-group">
                        <label>Toko:</label>
                        <input type="text" name="store" required>
                    </div>
                    <div class="form-group">
                        <label>Deskripsi:</label>
                        <input type="text" name="description" required>
                    </div>
                    <div class="form-group">
                        <label>Jumlah:</label>
                        <input type="number" step="0.01" name="amount" required>
                    </div>
                    <div class="form-group">
                        <label>Poin yang Didapat:</label>
                        <input type="number" name="points_earned" required>
                    </div>
                    <button type="submit" class="btn btn-success">Tambah Transaksi</button>
                </form>
            </div>
        </div>

        <!-- Form Tambah Voucher -->
        <div id="add-voucher" class="tab-content">
            <div class="form-container">
                <h2 class="card-title">Tambah Voucher Baru</h2>
                <form method="post">
                    <input type="hidden" name="action" value="add_voucher">
                    <div class="form-group">
                        <label>Nama Voucher:</label>
                        <input type="text" name="name" required>
                    </div>
                    <div class="form-group">
                        <label>Poin yang Dibutuhkan:</label>
                        <input type="number" name="points_required" required>
                    </div>
                    <div class="form-group">
                        <label>Deskripsi:</label>
                        <input type="text" name="description" required>
                    </div>
                    <div class="form-group">
                        <label>Toko (pisahkan dengan koma):</label>
                        <input type="text" name="stores" value="All Participating Stores" required>
                    </div>
                    <button type="submit" class="btn btn-success">Tambah Voucher</button>
                </form>
            </div>
        </div>

        <!-- Tampilan Semua Pelanggan -->
        <div id="all-customers" class="tab-content">
            <div class="card">
                <h2 class="card-title">Semua Data Pelanggan</h2>
                <table>
                    <thead>
                        <tr>
                            <th>ID</th>
                            <th>Nama</th>
                            <th>Email</th>
                            <th>Keanggotaan</th>
                            <th>Total Poin</th>
                            <th>Ubah</th>
                        </tr>
                    </thead>
                    <tbody>
                        <?php foreach($allCustomers as $customer): ?>
                        <tr>
                            <td><?php echo $customer['id']; ?></td>
                            <td><?php echo $customer['name']; ?></td>
                            <td><?php echo $customer['email']; ?></td>
                            <td><?php echo $customer['membership_tier']; ?></td>
                            <td><?php echo $customer['total_points']; ?></td>
                            <td>
                                <form method="post" style="display: inline;">
                                    <input type="hidden" name="action" value="switch_customer">
                                    <input type="hidden" name="customer_id" value="<?php echo $customer['id']; ?>">
                                    <button type="submit" class="btn btn-success" title="Ganti ke pelanggan ini">
                                        Ganti
                                    </button>
                                </form>
                            </td>
                        </tr>
                        <?php endforeach; ?>
                    </tbody>
                </table>
            </div>
        </div>

        <!-- Tampilan Semua Transaksi -->
        <div id="all-transactions" class="tab-content">
            <div class="card">
                <h2 class="card-title">Semua Data Transaksi</h2>
                <table>
                    <thead>
                        <tr>
                            <th>ID</th>
                            <th>ID Pelanggan</th>
                            <th>Tanggal</th>
                            <th>Toko</th>
                            <th>Jumlah</th>
                            <th>Poin</th>
                            <th>Status</th>
                        </tr>
                    </thead>
                    <tbody>
                        <?php foreach($allTransactions as $transaction): ?>
                        <tr>
                            <td><?php echo $transaction['id']; ?></td>
                            <td><?php echo $transaction['customer_id']; ?></td>
                            <td><?php echo $transaction['date']; ?></td>
                            <td><?php echo $transaction['store']; ?></td>
                            <td>Rp<?php echo number_format($transaction['amount'], 2); ?></td>
                            <td><?php echo $transaction['points_earned']; ?></td>
                            <td><?php echo $transaction['status']; ?></td>
                        </tr>
                        <?php endforeach; ?>
                    </tbody>
                </table>
            </div>
        </div>

        <!-- Tampilan Semua Voucher -->
        <div id="all-vouchers" class="tab-content">
            <div class="card">
                <h2 class="card-title">Semua Data Voucher</h2>
                <table>
                    <thead>
                        <tr>
                            <th>ID</th>
                            <th>Nama</th>
                            <th>Poin Dibutuhkan</th>
                            <th>Deskripsi</th>
                            <th>Toko</th>
                            <th>Status</th>
                            <th>Aksi</th>
                        </tr>
                    </thead>
                    <tbody>
                        <?php foreach($allVouchers as $voucher): ?>
                        <tr>
                            <td><?php echo $voucher['id']; ?></td>
                            <td><?php echo $voucher['name']; ?></td>
                            <td><?php echo $voucher['points_required']; ?></td>
                            <td><?php echo $voucher['description']; ?></td>
                            <td><?php echo implode(', ', $voucher['stores']); ?></td>
                            <td>
                                <span class="badge <?php echo $voucher['active'] ? 'badge-success' : 'badge-warning'; ?>">
                                    <?php echo $voucher['active'] ? 'Aktif' : 'Tidak Aktif'; ?>
                                </span>
                            </td>
                            <td>
                                <form method="post" style="display: inline;" onsubmit="return confirm('Anda yakin ingin menghapus voucher ini?')">
                                    <input type="hidden" name="action" value="delete_voucher">
                                    <input type="hidden" name="voucher_id" value="<?php echo $voucher['id']; ?>">
                                    <button type="submit" class="btn btn-danger">Hapus</button>
                                </form>
                            </td>
                        </tr>
                        <?php endforeach; ?>
                    </tbody>
                </table>
            </div>
        </div>
    </div>

    <script>
        function showTab(tabId) {
            // Sembunyikan semua tab content
            const contents = document.querySelectorAll('.tab-content');
            contents.forEach(content => {
                content.classList.remove('active');
            });
            
            // Hapus kelas aktif dari semua tab
            const tabs = document.querySelectorAll('.tab');
            tabs.forEach(tab => {
                tab.classList.remove('active');
            });
            
            // Tampilkan tab content yang dipilih
            document.getElementById(tabId).classList.add('active');
            
            // Tambahkan kelas aktif ke tab yang dipilih
            event.target.classList.add('active');
        }
    </script>
</body>
</html>