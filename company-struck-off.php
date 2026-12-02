<?php
/**
 * Online Law - Struck Off Companies & LLPs Directory (Section 248)
 * Public registry of dissolved / struck-off Indian Companies, LLPs & Foreign Companies
 */
require_once('includes/config.php');
require_once('includes/function.php');
require_once('includes/captcha.php');

// Ensure table exists fail-safe
if (function_exists('init_struck_off_table')) {
    init_struck_off_table();
}

$cin_param = isset($_GET['cin']) ? strtoupper(trim($_GET['cin'])) : '';
$q = isset($_GET['q']) ? trim($_GET['q']) : '';
$filter_category = isset($_GET['category']) ? strtoupper(trim($_GET['category'])) : '';
$filter_month = isset($_GET['month']) ? trim($_GET['month']) : '';
$page = isset($_GET['p']) ? max(1, intval($_GET['p'])) : 1;
$limit = 25;
$offset = ($page - 1) * $limit;

$single_company = null;
if (!empty($cin_param)) {
    $safe_cin = mysqli_real_escape_string($con, $cin_param);
    $single_res = direct_sql("SELECT * FROM companies_struck_off WHERE cin = '$safe_cin' LIMIT 1");
    if (!empty($single_res['data'][0])) {
        $single_company = $single_res['data'][0];
    }
}

if ($single_company) {
    $page_title = htmlspecialchars($single_company['company_name']) . " (" . htmlspecialchars($single_company['cin']) . ") - Struck Off Status | Online Law";
    $meta_desc = "Check MCA Strike Off details for " . $single_company['company_name'] . " (" . $single_company['cin'] . "). Status: STRUCK OFF under " . ($single_company['section_notice'] ?: 'Section 248') . ".";
    $canonical_url = $base_url . "company-struck-off/" . urlencode($single_company['cin']);
} else {
    $page_title = "Company Struck Off List | MCA Section 248 Struck Out Companies & LLPs (Updated 2026) - Online Law";
    $meta_desc = "Search the official directory of Struck Off Companies and LLPs in India under Section 248 of the Companies Act, 2013. Lookup CIN, LLPIN, strike-off date, and status.";
    $canonical_url = $base_url . "company-struck-off" . (!empty($q) ? "?q=" . urlencode($q) : "");
}

// Fetch summary stats
$stats = ['TOTAL' => 0, 'LLP' => 0, 'INDIAN' => 0, 'FOREIGN' => 0];
$stats_res = direct_sql("SELECT category, COUNT(*) as cnt FROM companies_struck_off GROUP BY category");
if (!empty($stats_res['data'])) {
    foreach ($stats_res['data'] as $st) {
        $cat = strtoupper($st['category'] ?? '');
        $cnt = (int)$st['cnt'];
        $stats['TOTAL'] += $cnt;
        if (isset($stats[$cat])) {
            $stats[$cat] += $cnt;
        }
    }
}

// Fetch distinct report months
$months_list = [];
$months_res = direct_sql("SELECT DISTINCT report_month FROM companies_struck_off WHERE report_month IS NOT NULL AND report_month != '' ORDER BY report_month DESC");
if (!empty($months_res['data'])) {
    foreach ($months_res['data'] as $mr) {
        $months_list[] = $mr['report_month'];
    }
}

// Query records when not in single view
$captcha_error = false;
$records = [];
$total_records = 0;
$total_pages = 1;

if (!$single_company) {
    if (!empty($q) && !olaw_validate_search_captcha()) {
        $captcha_error = true;
    }

    if (!$captcha_error) {
        $where = ["1=1"];
        if (!empty($q)) {
            $sq = mysqli_real_escape_string($con, $q);
            $where[] = "(cin LIKE '%$sq%' OR company_name LIKE '%$sq%')";
        }
        if (!empty($filter_category) && in_array($filter_category, ['INDIAN', 'LLP', 'FOREIGN'])) {
            $fc = mysqli_real_escape_string($con, $filter_category);
            $where[] = "category = '$fc'";
        }
        if (!empty($filter_month)) {
            $fm = mysqli_real_escape_string($con, $filter_month);
            $where[] = "report_month = '$fm'";
        }
        $where_sql = implode(' AND ', $where);

        $cnt_res = direct_sql("SELECT COUNT(*) as total FROM companies_struck_off WHERE $where_sql");
        $total_records = (int)($cnt_res['data'][0]['total'] ?? 0);
        $total_pages = max(1, ceil($total_records / $limit));
        if ($page > $total_pages) {
            $page = $total_pages;
            $offset = ($page - 1) * $limit;
        }

        $list_res = direct_sql("SELECT * FROM companies_struck_off WHERE $where_sql ORDER BY strike_off_date DESC, id DESC LIMIT $offset, $limit");
        $records = $list_res['data'] ?? [];
    }
}
?>
<!DOCTYPE html>
<html lang="en">
<head>
    <meta charset="utf-8">
    <meta http-equiv="X-UA-Compatible" content="IE=edge">
    <meta name="viewport" content="width=device-width, initial-scale=1">
    <meta name="author" content="<?php echo htmlspecialchars(!empty($dev_by) ? $dev_by : $inst_name); ?>">
    <title><?php echo $page_title; ?></title>
    <meta name="description" content="<?php echo htmlspecialchars($meta_desc); ?>">
    <meta name="keywords" content="company struck off list india, mca strike off report, llp struck off list, section 248 struck off companies, dissolved companies search, cin strike off check">
    <link rel="canonical" href="<?php echo htmlspecialchars($canonical_url); ?>">

    <meta property="og:title" content="<?php echo $page_title; ?>">
    <meta property="og:description" content="<?php echo htmlspecialchars($meta_desc); ?>">
    <meta property="og:type" content="website">
    <meta property="og:url" content="<?php echo htmlspecialchars($canonical_url); ?>">

    <style>
        body {
            background-color: #f8fafc;
            color: #1e293b;
        }
        .struck-hero {
            background: linear-gradient(180deg, #ffffff 0%, #fffaf5 55%, #f8fafc 100%);
            padding: 48px 0 62px 0;
            position: relative;
            overflow: hidden;
            border-bottom: 1px solid #e2e8f0;
        }
        .struck-pill {
            display: inline-flex;
            align-items: center;
            gap: 8px;
            background: #fff7ed;
            border: 1.5px solid #fdba74;
            color: #c2410c;
            padding: 5px 16px;
            border-radius: 50px;
            font-size: 12px;
            font-weight: 700;
            letter-spacing: 0.8px;
            text-transform: uppercase;
        }
        .struck-card-container {
            background: #ffffff;
            border: 1px solid #e2e8f0;
            border-radius: 20px;
            box-shadow: 0 10px 25px -5px rgba(0, 0, 0, 0.05);
            padding: 28px;
            margin-top: -36px;
            position: relative;
            z-index: 5;
        }
        .stat-mini-box {
            background: #f8fafc;
            border: 1px solid #e2e8f0;
            border-radius: 14px;
            padding: 14px 16px;
            transition: all 0.2s ease;
        }
        .stat-mini-box:hover {
            border-color: #fdba74;
            background: #fff7ed;
        }
        .cin-code-pill {
            font-family: 'JetBrains Mono', monospace;
            font-size: 13px;
            font-weight: 700;
            background: #f1f5f9;
            color: #0f172a;
            padding: 4px 10px;
            border-radius: 6px;
            border: 1px solid #cbd5e1;
            display: inline-flex;
            align-items: center;
            gap: 6px;
            text-decoration: none;
        }
        .cin-code-pill:hover {
            background: #fff7ed;
            border-color: #fb923c;
            color: #c2410c;
            text-decoration: none;
        }
        .struck-table th {
            background: #f8fafc;
            color: #475569;
            font-size: 12px;
            font-weight: 700;
            text-transform: uppercase;
            letter-spacing: 0.6px;
            border-top: none;
            border-bottom: 2px solid #e2e8f0;
            padding: 14px 12px;
        }
        .struck-table td {
            vertical-align: middle;
            padding: 14px 12px;
            font-size: 14px;
            border-color: #f1f5f9;
        }
        .struck-mobile-card {
            background: #ffffff;
            border: 1px solid #e2e8f0;
            border-radius: 14px;
            padding: 16px;
            margin-bottom: 12px;
        }
        @media (max-width: 767px) {
            .struck-card-container { padding: 18px 14px; margin-top: -22px; }
            .desktop-only { display: none !important; }
            .mobile-only { display: block !important; }
        }
        @media (min-width: 768px) {
            .mobile-only { display: none !important; }
            .desktop-only { display: block !important; }
        }
    </style>

    <?php require_once('includes/header.php'); ?>

<!-- Hero Banner -->
<section class="struck-hero">
    <div class="container">
        <div class="row justify-content-center text-center">
            <div class="col-lg-10 col-12">
                <div class="struck-pill mb-3">
                    <i class="fas fa-exclamation-triangle"></i> MCA SECTION 248 &bull; STRUCK OFF REGISTRY
                </div>
                <h1 class="font-weight-bold mb-2" style="font-family: var(--font-heading); font-size: clamp(26px, 3.8vw, 42px); line-height: 1.2; color: #0f172a;">
                    Struck Off <span style="color: #ea580c;">Companies &amp; LLPs</span> Directory
                </h1>
                <p class="mb-3" style="color: #475569; font-size: 15.5px; max-width: 720px; margin: 0 auto;">
                    Official registry of Indian Companies, LLPs, and Foreign entities marked Struck Off / Dissolved by the Registrar of Companies (ROC / MCA).
                </p>
                <ul class="list-inline mb-0" style="color: #64748b; font-size: 13.5px;">
                    <li class="list-inline-item"><a href="<?php echo $base_url; ?>index" style="color: #475569; text-decoration: none;"><i class="fas fa-home mr-1"></i> Home</a></li>
                    <li class="list-inline-item mx-2 text-muted">/</li>
                    <li class="list-inline-item"><a href="<?php echo $base_url; ?>company-incorporation" style="color: #475569; text-decoration: none;">MCA Companies</a></li>
                    <li class="list-inline-item mx-2 text-muted">/</li>
                    <li class="list-inline-item text-dark font-weight-bold">Company Struck Off</li>
                </ul>
            </div>
        </div>
    </div>
</section>

<!-- Main Content -->
<section class="py-4" style="padding-bottom: 70px !important;">
    <div class="container">
        <div class="struck-card-container">

            <?php if ($single_company): ?>
                <!-- Single Struck Off Company Detail View -->
                <div class="d-flex flex-wrap justify-content-between align-items-center mb-4 pb-3 border-bottom">
                    <div>
                        <span class="badge badge-warning text-dark px-3 py-1 font-weight-bold mb-2" style="background: #fef3c7; border: 1px solid #f59e0b;">
                            <i class="fas fa-ban mr-1"></i> STRUCK OFF / DISSOLVED
                        </span>
                        <h2 class="h4 font-weight-bold text-dark mb-1"><?php echo htmlspecialchars($single_company['company_name']); ?></h2>
                        <div class="text-muted small">CIN / LLPIN: <strong class="text-dark"><?php echo htmlspecialchars($single_company['cin']); ?></strong></div>
                    </div>
                    <div class="mt-3 mt-md-0">
                        <a href="<?php echo $base_url; ?>company-struck-off" class="btn btn-outline-secondary btn-sm font-weight-bold">
                            <i class="fas fa-arrow-left mr-1"></i> Back to Struck Off List
                        </a>
                    </div>
                </div>

                <div class="alert alert-warning border-warning mb-4" style="background: #fffbeb; color: #92400e; border-radius: 12px;">
                    <div class="d-flex align-items-start">
                        <i class="fas fa-gavel mt-1 mr-3" style="font-size: 18px;"></i>
                        <div>
                            <strong>Statutory Strike-Off Notice (<?php echo htmlspecialchars($single_company['section_notice'] ?: 'Section 248'); ?>)</strong>
                            <p class="mb-0 small mt-1">This entity appears in the official MCA Struck Off report. Its name has been struck off from the Register of Companies / LLPs.</p>
                        </div>
                    </div>
                </div>

                <div class="row">
                    <div class="col-md-6 mb-3">
                        <div class="p-3 rounded border bg-light h-100">
                            <small class="text-muted text-uppercase font-weight-bold d-block">CIN / LLPIN</small>
                            <span class="font-weight-bold text-dark" style="font-family: 'JetBrains Mono', monospace;"><?php echo htmlspecialchars($single_company['cin']); ?></span>
                        </div>
                    </div>
                    <div class="col-md-6 mb-3">
                        <div class="p-3 rounded border bg-light h-100">
                            <small class="text-muted text-uppercase font-weight-bold d-block">Category &amp; Class</small>
                            <span class="font-weight-bold text-dark"><?php echo htmlspecialchars($single_company['category']); ?> &bull; <?php echo htmlspecialchars($single_company['class'] ?: $single_company['company_type'] ?: 'N/A'); ?></span>
                        </div>
                    </div>
                    <div class="col-md-4 mb-3">
                        <div class="p-3 rounded border bg-light h-100">
                            <small class="text-muted text-uppercase font-weight-bold d-block">Strike Off Date</small>
                            <span class="font-weight-bold text-dark"><?php echo !empty($single_company['strike_off_date']) ? date('d M Y', strtotime($single_company['strike_off_date'])) : 'N/A'; ?></span>
                        </div>
                    </div>
                    <div class="col-md-4 mb-3">
                        <div class="p-3 rounded border bg-light h-100">
                            <small class="text-muted text-uppercase font-weight-bold d-block">Report Month</small>
                            <span class="font-weight-bold text-dark"><?php echo htmlspecialchars($single_company['report_month'] ?: 'N/A'); ?></span>
                        </div>
                    </div>
                    <div class="col-md-4 mb-3">
                        <div class="p-3 rounded border bg-light h-100">
                            <small class="text-muted text-uppercase font-weight-bold d-block">ROC / Jurisdiction</small>
                            <span class="font-weight-bold text-dark"><?php echo htmlspecialchars($single_company['roc_name'] ?: 'MCA India'); ?></span>
                        </div>
                    </div>
                </div>

                <div class="mt-3 pt-3 border-top d-flex flex-wrap justify-content-between align-items-center" style="gap: 10px;">
                    <a href="<?php echo $base_url; ?>company-incorporation/<?php echo urlencode($single_company['cin']); ?>" class="btn btn-primary btn-sm font-weight-bold">
                        <i class="fas fa-search mr-1"></i> Check in Incorporation Master Directory
                    </a>
                    <a href="https://www.mca.gov.in/content/mca/global/en/mca/master-data/MDS.html" target="_blank" rel="noopener noreferrer" class="btn btn-outline-dark btn-sm font-weight-bold">
                        <i class="fas fa-external-link-alt mr-1"></i> Verify on MCA Portal
                    </a>
                </div>

            <?php else: ?>
                <!-- Stats Strip -->
                <div class="row mb-4">
                    <div class="col-6 col-md-3 mb-2 mb-md-0">
                        <a href="<?php echo $base_url; ?>company-struck-off" class="stat-mini-box d-block text-decoration-none">
                            <div class="small text-muted font-weight-bold text-uppercase">Total Struck Off</div>
                            <div class="h4 font-weight-bold text-dark mb-0"><?php echo number_format($stats['TOTAL']); ?></div>
                        </a>
                    </div>
                    <div class="col-6 col-md-3 mb-2 mb-md-0">
                        <a href="<?php echo $base_url; ?>company-struck-off?category=LLP" class="stat-mini-box d-block text-decoration-none">
                            <div class="small text-muted font-weight-bold text-uppercase">Struck Off LLPs</div>
                            <div class="h4 font-weight-bold text-warning mb-0" style="color: #d97706 !important;"><?php echo number_format($stats['LLP']); ?></div>
                        </a>
                    </div>
                    <div class="col-6 col-md-3">
                        <a href="<?php echo $base_url; ?>company-struck-off?category=INDIAN" class="stat-mini-box d-block text-decoration-none">
                            <div class="small text-muted font-weight-bold text-uppercase">Indian Companies</div>
                            <div class="h4 font-weight-bold text-primary mb-0"><?php echo number_format($stats['INDIAN']); ?></div>
                        </a>
                    </div>
                    <div class="col-6 col-md-3">
                        <a href="<?php echo $base_url; ?>company-struck-off?category=FOREIGN" class="stat-mini-box d-block text-decoration-none">
                            <div class="small text-muted font-weight-bold text-uppercase">Foreign Companies</div>
                            <div class="h4 font-weight-bold text-info mb-0"><?php echo number_format($stats['FOREIGN']); ?></div>
                        </a>
                    </div>
                </div>

                <!-- Search & Filter Form -->
                <form method="get" action="<?php echo $base_url; ?>company-struck-off" class="mb-4 p-3 rounded border" style="background: #f8fafc; border-radius: 14px !important;">
                    <div class="row align-items-center">
                        <div class="col-lg-5 col-md-12 mb-2 mb-lg-0">
                            <input type="text" name="q" class="form-control" style="height: 46px; border-radius: 10px;" placeholder="Search by CIN / LLPIN or Company / LLP Name..." value="<?php echo htmlspecialchars($q); ?>">
                        </div>
                        <div class="col-lg-2 col-md-4 mb-2 mb-lg-0">
                            <select name="category" class="form-control" style="height: 46px; border-radius: 10px;">
                                <option value="">All Categories</option>
                                <option value="LLP" <?php echo ($filter_category === 'LLP') ? 'selected' : ''; ?>>LLP</option>
                                <option value="INDIAN" <?php echo ($filter_category === 'INDIAN') ? 'selected' : ''; ?>>Indian Company</option>
                                <option value="FOREIGN" <?php echo ($filter_category === 'FOREIGN') ? 'selected' : ''; ?>>Foreign Company</option>
                            </select>
                        </div>
                        <div class="col-lg-3 col-md-4 mb-2 mb-lg-0">
                            <select name="month" class="form-control" style="height: 46px; border-radius: 10px;">
                                <option value="">All Report Months</option>
                                <?php foreach ($months_list as $m): ?>
                                    <option value="<?php echo htmlspecialchars($m); ?>" <?php echo ($filter_month === $m) ? 'selected' : ''; ?>><?php echo htmlspecialchars($m); ?></option>
                                <?php endforeach; ?>
                            </select>
                        </div>
                        <div class="col-lg-2 col-md-4">
                            <button type="submit" class="btn btn-primary btn-block font-weight-bold" style="height: 46px; border-radius: 10px; background: linear-gradient(135deg, #ff671f, #ea580c); border: none;">
                                <i class="fas fa-search mr-1"></i> Search
                            </button>
                        </div>
                        <div class="col-12 mt-2 pt-2 d-flex align-items-center justify-content-center flex-wrap" style="gap: 8px;">
                            <span class="small font-weight-bold text-muted"><i class="fas fa-shield-alt text-primary mr-1"></i> Security Code (for keyword search):</span>
                            <?php echo olaw_render_search_captcha_widget('_struck_off'); ?>
                        </div>
                    </div>
                </form>

                <?php if ($captcha_error): ?>
                    <div class="alert alert-danger rounded-lg">
                        <i class="fas fa-exclamation-circle mr-1"></i> Invalid or expired security code. Please enter the security code shown above and search again.
                    </div>
                <?php elseif (empty($records)): ?>
                    <div class="text-center py-5">
                        <i class="fas fa-folder-open text-muted mb-3" style="font-size: 42px; opacity: 0.4;"></i>
                        <h4 class="font-weight-bold text-dark">No Struck Off Records Found</h4>
                        <p class="text-muted small mb-3">Try clearing filters or searching with a different CIN, LLPIN, or company name.</p>
                        <a href="<?php echo $base_url; ?>company-struck-off" class="btn btn-outline-primary btn-sm font-weight-bold">Reset Filters</a>
                    </div>
                <?php else: ?>
                    <div class="d-flex flex-wrap justify-content-between align-items-center mb-3">
                        <div class="small text-muted">
                            Showing <strong><?php echo number_format($offset + 1); ?></strong> &ndash; <strong><?php echo number_format(min($offset + $limit, $total_records)); ?></strong> of <strong><?php echo number_format($total_records); ?></strong> struck-off entities
                        </div>
                        <div class="small text-muted">
                            Page <strong><?php echo $page; ?></strong> of <strong><?php echo $total_pages; ?></strong>
                        </div>
                    </div>

                    <!-- Desktop Table -->
                    <div class="table-responsive desktop-only">
                        <table class="table table-hover struck-table">
                            <thead>
                                <tr>
                                    <th style="width: 60px;">#</th>
                                    <th style="width: 175px;">CIN / LLPIN</th>
                                    <th>Company / LLP Name</th>
                                    <th style="width: 110px;">Category</th>
                                    <th style="width: 130px;">Strike Off Date</th>
                                    <th style="width: 120px;">Notice</th>
                                    <th style="width: 120px;">Status</th>
                                </tr>
                            </thead>
                            <tbody>
                                <?php foreach ($records as $idx => $row): ?>
                                    <tr>
                                        <td class="text-muted font-weight-bold"><?php echo number_format($offset + $idx + 1); ?></td>
                                        <td>
                                            <a href="<?php echo $base_url; ?>company-struck-off/<?php echo urlencode($row['cin']); ?>" class="cin-code-pill" title="View Strike-Off Details">
                                                <?php echo htmlspecialchars($row['cin']); ?>
                                            </a>
                                        </td>
                                        <td>
                                            <a href="<?php echo $base_url; ?>company-struck-off/<?php echo urlencode($row['cin']); ?>" class="font-weight-bold text-dark text-decoration-none">
                                                <?php echo htmlspecialchars($row['company_name']); ?>
                                            </a>
                                            <?php if (!empty($row['company_type'])): ?>
                                                <div class="small text-muted"><?php echo htmlspecialchars($row['company_type']); ?></div>
                                            <?php endif; ?>
                                        </td>
                                        <td>
                                            <span class="badge badge-light border px-2 py-1 font-weight-bold"><?php echo htmlspecialchars($row['category']); ?></span>
                                        </td>
                                        <td class="text-muted small font-weight-bold">
                                            <?php echo !empty($row['strike_off_date']) ? date('d M Y', strtotime($row['strike_off_date'])) : ($row['report_month'] ?: 'N/A'); ?>
                                        </td>
                                        <td class="small text-muted">
                                            <?php echo htmlspecialchars($row['section_notice'] ?: 'Section 248'); ?>
                                        </td>
                                        <td>
                                            <span class="badge badge-warning text-dark px-2 py-1 font-weight-bold" style="background: #fef3c7; border: 1px solid #f59e0b;">
                                                STRUCK OFF
                                            </span>
                                        </td>
                                    </tr>
                                <?php endforeach; ?>
                            </tbody>
                        </table>
                    </div>

                    <!-- Mobile Cards -->
                    <div class="mobile-only">
                        <?php foreach ($records as $row): ?>
                            <div class="struck-mobile-card">
                                <div class="d-flex justify-content-between align-items-start mb-2">
                                    <a href="<?php echo $base_url; ?>company-struck-off/<?php echo urlencode($row['cin']); ?>" class="cin-code-pill">
                                        <?php echo htmlspecialchars($row['cin']); ?>
                                    </a>
                                    <span class="badge badge-warning text-dark px-2 py-1 font-weight-bold" style="background: #fef3c7; border: 1px solid #f59e0b;">STRUCK OFF</span>
                                </div>
                                <h6 class="font-weight-bold text-dark mb-1">
                                    <a href="<?php echo $base_url; ?>company-struck-off/<?php echo urlencode($row['cin']); ?>" class="text-dark text-decoration-none">
                                        <?php echo htmlspecialchars($row['company_name']); ?>
                                    </a>
                                </h6>
                                <div class="small text-muted">
                                    <span><?php echo htmlspecialchars($row['category']); ?></span> &bull;
                                    <span><?php echo !empty($row['strike_off_date']) ? date('d M Y', strtotime($row['strike_off_date'])) : ($row['report_month'] ?: 'N/A'); ?></span> &bull;
                                    <span><?php echo htmlspecialchars($row['section_notice'] ?: 'Section 248'); ?></span>
                                </div>
                            </div>
                        <?php endforeach; ?>
                    </div>

                    <!-- Pagination -->
                    <?php if ($total_pages > 1): ?>
                        <?php
                        $qs_base = [];
                        if (!empty($q)) $qs_base['q'] = $q;
                        if (!empty($filter_category)) $qs_base['category'] = $filter_category;
                        if (!empty($filter_month)) $qs_base['month'] = $filter_month;
                        $make_page_url = function($p_num) use ($base_url, $qs_base) {
                            $qs_base['p'] = $p_num;
                            return $base_url . 'company-struck-off?' . http_build_query($qs_base);
                        };
                        ?>
                        <nav aria-label="Struck Off Pagination" class="mt-4">
                            <ul class="pagination justify-content-center flex-wrap">
                                <li class="page-item <?php echo ($page <= 1) ? 'disabled' : ''; ?>">
                                    <a class="page-link" href="<?php echo $make_page_url(max(1, $page - 1)); ?>">&laquo; Prev</a>
                                </li>
                                <?php
                                $start_p = max(1, $page - 2);
                                $end_p = min($total_pages, $page + 2);
                                for ($i = $start_p; $i <= $end_p; $i++):
                                ?>
                                    <li class="page-item <?php echo ($i === $page) ? 'active' : ''; ?>">
                                        <a class="page-link" href="<?php echo $make_page_url($i); ?>"><?php echo $i; ?></a>
                                    </li>
                                <?php endfor; ?>
                                <li class="page-item <?php echo ($page >= $total_pages) ? 'disabled' : ''; ?>">
                                    <a class="page-link" href="<?php echo $make_page_url(min($total_pages, $page + 1)); ?>">Next &raquo;</a>
                                </li>
                            </ul>
                        </nav>
                    <?php endif; ?>
                <?php endif; ?>
            <?php endif; ?>

        </div>
    </div>
</section>

<?php require_once('includes/footer.php'); ?>
