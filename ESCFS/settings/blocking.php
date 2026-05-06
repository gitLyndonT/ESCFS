<?php
session_start();
require_once '../includes/db_connect.php';

if (!isset($_SESSION['admin_id'])) {
    header("Location: ../login.php");
    exit();
}

$admin_name     = $_SESSION['username'];
$blocked_items  = $conn->query("SELECT * FROM blocked_items ORDER BY item_type ASC, created_at DESC");
$url_count      = $conn->query("SELECT COUNT(*) as c FROM blocked_items WHERE item_type='URL'")->fetch_assoc()['c'] ?? 0;
$file_count     = $conn->query("SELECT COUNT(*) as c FROM blocked_items WHERE item_type='FILE'")->fetch_assoc()['c'] ?? 0;
$total          = $url_count + $file_count;
?>
<!DOCTYPE html>
<html lang="en">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title>Policy Enforcement — ESCFS DICT</title>
    <meta name="description" content="Centralized access control: block websites, URLs, and applications across all monitored endpoints.">
    <link rel="stylesheet" href="../assets/css/style.css">
    <link href="https://fonts.googleapis.com/css2?family=Orbitron:wght@400;700;900&family=Inter:wght@300;400;500;600;700&family=JetBrains+Mono:wght@400;600&display=swap" rel="stylesheet">
    <style>
        body { overflow-y: auto; }

        .page-wrap {
            padding: 2rem 2.5rem;
            max-width: 1300px;
            margin: 0 auto;
        }

        /* ====== STAT ROW ====== */
        .stat-row {
            display: grid;
            grid-template-columns: repeat(3, 1fr);
            gap: 1.25rem;
            margin-bottom: 2rem;
        }

        .stat-card {
            background: var(--card-bg);
            border: 1px solid var(--border);
            border-radius: 1.25rem;
            padding: 1.5rem;
            backdrop-filter: blur(12px);
            display: flex;
            align-items: center;
            gap: 1.25rem;
            transition: border-color 0.3s, transform 0.3s;
        }

        .stat-card:hover {
            transform: translateY(-3px);
        }

        .stat-card.total  { border-top: 3px solid var(--primary-color); }
        .stat-card.url    { border-top: 3px solid #6366f1; }
        .stat-card.file   { border-top: 3px solid var(--danger); }

        .stat-icon {
            width: 48px; height: 48px;
            border-radius: 12px;
            display: flex; align-items: center; justify-content: center;
            font-size: 1.4rem;
            flex-shrink: 0;
        }

        .stat-icon.total { background: rgba(0,242,254,0.1); }
        .stat-icon.url   { background: rgba(99,102,241,0.1); }
        .stat-icon.file  { background: rgba(239,68,68,0.1); }

        .stat-text h3 {
            font-size: 2rem;
            font-weight: 700;
            margin: 0;
            line-height: 1;
        }

        .stat-text h3.total { color: var(--primary-color); }
        .stat-text h3.url   { color: #818cf8; }
        .stat-text h3.file  { color: var(--danger); }

        .stat-text p {
            font-size: 0.75rem;
            color: var(--text-muted);
            margin: 0.4rem 0 0;
        }

        /* ====== MAIN CARD ====== */
        .policy-card {
            background: var(--card-bg);
            border: 1px solid var(--border);
            border-radius: 1.5rem;
            backdrop-filter: blur(16px);
            overflow: hidden;
        }

        .policy-card-hdr {
            padding: 1.5rem 2rem;
            border-bottom: 1px solid var(--border);
            display: flex;
            align-items: center;
            gap: 1rem;
            background: rgba(0,0,0,0.15);
        }

        .policy-card-hdr h2 {
            font-family: 'Orbitron', sans-serif;
            font-size: 0.9rem;
            letter-spacing: 2px;
            color: var(--primary-color);
            margin: 0;
            flex: 1;
        }

        /* Filter tabs */
        .filter-tabs {
            display: flex;
            gap: 0.5rem;
        }

        .ftab {
            padding: 0.4rem 1rem;
            border-radius: 20px;
            border: 1px solid var(--border);
            background: transparent;
            color: var(--text-muted);
            font-size: 0.72rem;
            font-weight: 600;
            cursor: pointer;
            transition: all 0.2s;
        }
        .ftab:hover, .ftab.active { background: rgba(0,242,254,0.1); color: var(--primary-color); border-color: rgba(0,242,254,0.3); }
        .ftab.url.active { background: rgba(99,102,241,0.1); color: #818cf8; border-color: rgba(99,102,241,0.3); }
        .ftab.file.active { background: rgba(239,68,68,0.1); color: var(--danger); border-color: rgba(239,68,68,0.3); }

        .btn-add-policy {
            background: var(--primary-color);
            color: #020617;
            border: none;
            padding: 0.65rem 1.4rem;
            border-radius: 10px;
            font-size: 0.78rem;
            font-weight: 700;
            cursor: pointer;
            transition: all 0.3s;
            display: flex;
            align-items: center;
            gap: 0.5rem;
        }

        .btn-add-policy:hover {
            box-shadow: 0 0 20px rgba(0,242,254,0.4);
            transform: translateY(-2px);
        }

        /* ====== POLICY TABLE ====== */
        .policy-table {
            width: 100%;
            border-collapse: collapse;
        }

        .policy-table thead {
            position: sticky;
            top: 0;
            z-index: 2;
        }

        .policy-table th {
            padding: 1rem 1.25rem;
            text-align: left;
            font-size: 0.65rem;
            color: var(--text-muted);
            text-transform: uppercase;
            letter-spacing: 2px;
            background: rgba(15,23,42,0.9);
            border-bottom: 1px solid var(--border);
        }

        .policy-row {
            transition: background 0.2s;
            border-bottom: 1px solid rgba(255,255,255,0.03);
        }

        .policy-row:hover { background: rgba(255,255,255,0.025); }

        .policy-table td {
            padding: 1.1rem 1.25rem;
            font-size: 0.85rem;
            vertical-align: middle;
        }

        .type-pill {
            display: inline-flex;
            align-items: center;
            gap: 0.4rem;
            padding: 0.3rem 0.8rem;
            border-radius: 20px;
            font-size: 0.68rem;
            font-weight: 700;
            letter-spacing: 0.5px;
        }

        .pill-url  { background: rgba(99,102,241,0.12); color: #818cf8; border: 1px solid rgba(99,102,241,0.25); }
        .pill-file { background: rgba(239,68,68,0.12);  color: var(--danger); border: 1px solid rgba(239,68,68,0.25); }

        .policy-value {
            font-family: 'JetBrains Mono', monospace;
            font-size: 0.82rem;
            color: #fff;
            max-width: 340px;
            overflow: hidden;
            text-overflow: ellipsis;
            white-space: nowrap;
        }

        .policy-reason {
            font-size: 0.78rem;
            color: var(--text-muted);
            max-width: 200px;
            overflow: hidden;
            text-overflow: ellipsis;
            white-space: nowrap;
        }

        .policy-time {
            font-size: 0.7rem;
            color: var(--text-muted);
            font-family: 'JetBrains Mono', monospace;
        }

        .btn-delete {
            background: rgba(239,68,68,0.08);
            color: var(--danger);
            border: 1px solid rgba(239,68,68,0.18);
            padding: 0.35rem 0.8rem;
            border-radius: 8px;
            font-size: 0.7rem;
            font-weight: 700;
            cursor: pointer;
            transition: all 0.2s;
            display: flex;
            align-items: center;
            gap: 0.4rem;
        }

        .btn-delete:hover { background: var(--danger); color: #fff; border-color: var(--danger); }

        .empty-state {
            text-align: center;
            padding: 5rem 2rem;
            color: var(--text-muted);
        }

        .empty-state .empty-icon { font-size: 3rem; opacity: 0.2; margin-bottom: 1rem; }
        .empty-state p { font-size: 0.85rem; }

        /* ====== SEARCH BAR ====== */
        .search-bar {
            padding: 1rem 2rem;
            border-bottom: 1px solid var(--border);
            background: rgba(0,0,0,0.1);
        }

        .search-input {
            background: rgba(0,0,0,0.3);
            border: 1px solid var(--border);
            border-radius: 10px;
            color: #fff;
            padding: 0.65rem 1rem;
            font-size: 0.82rem;
            width: 320px;
            outline: none;
            transition: border-color 0.2s;
        }

        .search-input:focus { border-color: var(--primary-color); }
        .search-input::placeholder { color: var(--text-muted); }

        /* ====== ADD POLICY MODAL ====== */
        .modal-overlay {
            position: fixed;
            top: 0; left: 0; right: 0; bottom: 0;
            background: rgba(2,6,23,0.88);
            backdrop-filter: blur(14px);
            display: none;
            align-items: center;
            justify-content: center;
            z-index: 1000;
        }

        .modal-box {
            background: rgba(15,23,42,0.98);
            border: 1px solid var(--border);
            border-top: 3px solid var(--primary-color);
            border-radius: 1.5rem;
            width: 520px;
            padding: 2.5rem;
            animation: slideUp 0.25s ease;
        }

        @keyframes slideUp {
            from { opacity: 0; transform: translateY(20px); }
            to   { opacity: 1; transform: translateY(0); }
        }

        .modal-box h3 {
            font-family: 'Orbitron', sans-serif;
            font-size: 1rem;
            color: #fff;
            margin: 0 0 0.4rem;
            letter-spacing: 1.5px;
        }

        .modal-box p {
            font-size: 0.78rem;
            color: var(--text-muted);
            margin: 0 0 2rem;
        }

        /* Type toggle */
        .type-toggle {
            display: flex;
            gap: 0;
            border-radius: 10px;
            overflow: hidden;
            border: 1px solid var(--border);
            margin-bottom: 1.5rem;
        }

        .type-option {
            flex: 1;
            padding: 0.85rem;
            text-align: center;
            cursor: pointer;
            font-size: 0.8rem;
            font-weight: 600;
            transition: all 0.2s;
            background: rgba(0,0,0,0.2);
            color: var(--text-muted);
        }

        .type-option.active-url  { background: rgba(99,102,241,0.2); color: #818cf8; }
        .type-option.active-file { background: rgba(239,68,68,0.15); color: var(--danger); }

        .form-field { margin-bottom: 1.4rem; }

        .form-field label {
            display: block;
            font-size: 0.7rem;
            color: var(--text-muted);
            text-transform: uppercase;
            letter-spacing: 1px;
            margin-bottom: 0.5rem;
        }

        .form-field input, .form-field select {
            width: 100%;
            background: rgba(0,0,0,0.35);
            border: 1px solid var(--border);
            border-radius: 10px;
            color: #fff;
            padding: 0.85rem 1rem;
            font-size: 0.85rem;
            outline: none;
            transition: border-color 0.2s;
        }

        .form-field input:focus { border-color: var(--primary-color); }
        .form-field input::placeholder { color: var(--text-muted); }

        .modal-hint {
            font-size: 0.72rem;
            color: var(--text-muted);
            margin-top: 0.4rem;
        }

        .modal-actions {
            display: flex;
            gap: 1rem;
            margin-top: 2rem;
        }

        .btn-cancel {
            flex: 1;
            padding: 0.85rem;
            border-radius: 10px;
            border: 1px solid var(--border);
            background: rgba(255,255,255,0.03);
            color: var(--text-muted);
            font-size: 0.82rem;
            font-weight: 600;
            cursor: pointer;
            transition: all 0.2s;
        }

        .btn-cancel:hover { background: rgba(255,255,255,0.07); color: #fff; }

        .btn-enforce {
            flex: 2;
            padding: 0.85rem;
            border-radius: 10px;
            border: none;
            background: var(--primary-color);
            color: #020617;
            font-size: 0.82rem;
            font-weight: 700;
            cursor: pointer;
            transition: all 0.3s;
        }

        .btn-enforce:hover { box-shadow: 0 0 20px rgba(0,242,254,0.35); transform: translateY(-1px); }

        /* Toast notification */
        .toast {
            position: fixed;
            bottom: 2rem;
            right: 2rem;
            background: rgba(16,185,129,0.15);
            border: 1px solid rgba(16,185,129,0.3);
            color: #10b981;
            padding: 0.85rem 1.5rem;
            border-radius: 10px;
            font-size: 0.82rem;
            font-weight: 600;
            z-index: 9999;
            opacity: 0;
            transition: opacity 0.3s;
            display: flex;
            align-items: center;
            gap: 0.5rem;
        }

        .toast.show { opacity: 1; }
        .toast.error { background: rgba(239,68,68,0.15); border-color: rgba(239,68,68,0.3); color: var(--danger); }
    </style>
</head>
<body>
<?php include '../includes/navigation.php'; ?>
<div class="main-wrapper">
    <header>
        <div>
            <h1>POLICY ENFORCEMENT</h1>
        </div>
        <div class="header-info">
            <div class="admin-meta">
                <span>Admin: <strong style="color:#fff;"><?php echo ucwords($admin_name); ?></strong></span>
            </div>
        </div>
    </header>

    <div class="page-wrap">
        <!-- Stats Row -->
        <div class="stat-row">
            <div class="stat-card total">
                <div class="stat-icon total">🛡️</div>
                <div class="stat-text">
                    <h3 class="total"><?php echo $total; ?></h3>
                    <p>Total Active Policies</p>
                </div>
            </div>
            <div class="stat-card url">
                <div class="stat-icon url">🌐</div>
                <div class="stat-text">
                    <h3 class="url"><?php echo $url_count; ?></h3>
                    <p>Website / URL Blocks</p>
                </div>
            </div>
            <div class="stat-card file">
                <div class="stat-icon file">⚙️</div>
                <div class="stat-text">
                    <h3 class="file"><?php echo $file_count; ?></h3>
                    <p>Application Blocks</p>
                </div>
            </div>
        </div>

        <!-- Main Policy Card -->
        <div class="policy-card">
            <div class="policy-card-hdr">
                <h2>ACCESS CONTROL POLICIES</h2>
                <div class="filter-tabs">
                    <button class="ftab active" id="tab-all" onclick="filterTable('all')">ALL</button>
                    <button class="ftab url" id="tab-url" onclick="filterTable('URL')">WEBSITES</button>
                    <button class="ftab file" id="tab-file" onclick="filterTable('FILE')">APPLICATIONS</button>
                </div>
                <button class="btn-add-policy" onclick="openModal()">
                    ＋ ADD POLICY
                </button>
            </div>

            <div class="search-bar">
                <input class="search-input" type="text" placeholder="🔍  Search policies..." id="search-input" oninput="searchTable(this.value)">
            </div>

            <div style="overflow-x:auto;">
                <table class="policy-table" id="policy-table">
                    <thead>
                        <tr>
                            <th style="width:120px;">TYPE</th>
                            <th>VALUE / TARGET</th>
                            <th>REASON</th>
                            <th>ADDED</th>
                            <th style="width:120px;">ACTION</th>
                        </tr>
                    </thead>
                    <tbody id="policy-tbody">
                        <?php
                        $conn->query("SELECT * FROM blocked_items ORDER BY item_type ASC, created_at DESC")->data_seek(0);
                        $blocked_items = $conn->query("SELECT * FROM blocked_items ORDER BY created_at DESC");
                        if ($blocked_items->num_rows > 0):
                            while($row = $blocked_items->fetch_assoc()):
                                $typeClass = $row['item_type'] === 'URL' ? 'pill-url' : 'pill-file';
                                $typeIcon  = $row['item_type'] === 'URL' ? '🌐' : '⚙️';
                        ?>
                        <tr class="policy-row" data-type="<?php echo $row['item_type']; ?>">
                            <td>
                                <span class="type-pill <?php echo $typeClass; ?>">
                                    <?php echo $typeIcon . ' ' . $row['item_type']; ?>
                                </span>
                            </td>
                            <td><div class="policy-value" title="<?php echo htmlspecialchars($row['item_value']); ?>"><?php echo htmlspecialchars($row['item_value']); ?></div></td>
                            <td><div class="policy-reason" title="<?php echo htmlspecialchars($row['reason']); ?>"><?php echo htmlspecialchars($row['reason'] ?: '—'); ?></div></td>
                            <td><span class="policy-time"><?php echo date('M d, Y', strtotime($row['created_at'])); ?></span></td>
                            <td>
                                <button class="btn-delete" onclick="removePolicy(<?php echo $row['id']; ?>, this)">
                                    🗑 REMOVE
                                </button>
                            </td>
                        </tr>
                        <?php endwhile; else: ?>
                        <tr>
                            <td colspan="5">
                                <div class="empty-state">
                                    <div class="empty-icon">🛡️</div>
                                    <p>No active policies. Add your first block to protect endpoints.</p>
                                </div>
                            </td>
                        </tr>
                        <?php endif; ?>
                    </tbody>
                </table>
            </div>
        </div>
    </div>
</div>

<!-- ===== ADD POLICY MODAL ===== -->
<div id="modal" class="modal-overlay">
    <div class="modal-box">
        <h3>NEW POLICY DEFINITION</h3>
        <p>Define a URL or application to block across all connected endpoints.</p>

        <div class="type-toggle">
            <div class="type-option active-url" id="toggle-url" onclick="setType('URL')">
                🌐 &nbsp;Website / URL Block
            </div>
            <div class="type-option" id="toggle-file" onclick="setType('FILE')">
                ⚙️ &nbsp;Application Block
            </div>
        </div>
        <input type="hidden" id="selected-type" value="URL">

        <div class="form-field">
            <label id="value-label">Website URL</label>
            <input type="text" id="itemValue" placeholder="e.g. facebook.com or https://www.youtube.com">
            <p class="modal-hint" id="value-hint">Enter the website domain or full URL to block. Partial matches are supported.</p>
        </div>

        <div class="form-field">
            <label>Reason for Block <span style="color:var(--text-muted)">(optional)</span></label>
            <input type="text" id="blockReason" placeholder="e.g. Non-work related, Policy violation">
        </div>

        <div class="modal-actions">
            <button class="btn-cancel" onclick="closeModal()">CANCEL</button>
            <button class="btn-enforce" onclick="addPolicy()">🛡️ ENFORCE POLICY</button>
        </div>
    </div>
</div>

<div id="toast" class="toast">✓ Policy added</div>

<script>
let activeFilter = 'all';

function filterTable(type) {
    activeFilter = type;
    document.querySelectorAll('.ftab').forEach(t => t.classList.remove('active'));
    const tabMap = { all: 'tab-all', URL: 'tab-url', FILE: 'tab-file' };
    document.getElementById(tabMap[type])?.classList.add('active');
    applyFilters();
}

function searchTable(q) { applyFilters(q); }

function applyFilters(q = document.getElementById('search-input').value) {
    document.querySelectorAll('.policy-row').forEach(row => {
        const typeMatch = activeFilter === 'all' || row.dataset.type === activeFilter;
        const text      = row.textContent.toLowerCase();
        const qMatch    = !q || text.includes(q.toLowerCase());
        row.style.display = typeMatch && qMatch ? '' : 'none';
    });
}

// ===== Modal =====
function openModal()  { document.getElementById('modal').style.display = 'flex'; }
function closeModal() { document.getElementById('modal').style.display = 'none'; }

document.getElementById('modal').addEventListener('click', function(e) {
    if (e.target === this) closeModal();
});

function setType(type) {
    document.getElementById('selected-type').value = type;
    if (type === 'URL') {
        document.getElementById('toggle-url').className  = 'type-option active-url';
        document.getElementById('toggle-file').className = 'type-option';
        document.getElementById('value-label').textContent = 'Website URL';
        document.getElementById('itemValue').placeholder  = 'e.g. facebook.com or https://www.youtube.com';
        document.getElementById('value-hint').textContent  = 'Enter the domain or URL. Partial matches are blocked.';
    } else {
        document.getElementById('toggle-url').className  = 'type-option';
        document.getElementById('toggle-file').className = 'type-option active-file';
        document.getElementById('value-label').textContent = 'Application / Process Name';
        document.getElementById('itemValue').placeholder  = 'e.g. chrome.exe, vlc.exe, game.exe';
        document.getElementById('value-hint').textContent  = 'Enter the executable filename. The running process will be terminated on all endpoints.';
    }
}

async function addPolicy() {
    const type   = document.getElementById('selected-type').value;
    const value  = document.getElementById('itemValue').value.trim();
    const reason = document.getElementById('blockReason').value.trim();

    if (!value) {
        showToast('⚠ Please enter a target value.', true);
        return;
    }

    const resp = await fetch('../api/add_block.php', {
        method:  'POST',
        headers: { 'Content-Type': 'application/json' },
        body:    JSON.stringify({ type, value, reason })
    });
    const res = await resp.json();
    if (res.status === 'success') {
        showToast('✓ Policy enforced: ' + value);
        setTimeout(() => location.reload(), 1000);
    } else {
        showToast('✕ Error: ' + res.message, true);
    }
}

async function removePolicy(id, btn) {
    if (!confirm('Remove this policy? Endpoints will stop enforcing it within 60 seconds.')) return;
    btn.disabled = true;
    btn.textContent = '...';

    const resp = await fetch('../api/remove_block.php', {
        method:  'POST',
        headers: { 'Content-Type': 'application/json' },
        body:    JSON.stringify({ id })
    });
    const res = await resp.json();
    if (res.status === 'success') {
        btn.closest('tr').style.opacity = '0';
        btn.closest('tr').style.transition = 'opacity 0.4s';
        setTimeout(() => location.reload(), 400);
    } else {
        showToast('✕ Error: ' + res.message, true);
        btn.disabled = false;
        btn.textContent = '🗑 REMOVE';
    }
}

function showToast(msg, isError = false) {
    const t = document.getElementById('toast');
    t.textContent = msg;
    t.className   = 'toast' + (isError ? ' error' : '');
    t.classList.add('show');
    setTimeout(() => t.classList.remove('show'), 3500);
}
</script>
</body>
</html>
