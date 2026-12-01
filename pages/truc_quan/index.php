<?php
/**
 * Trang Trực quan hóa thuật toán (Algorithm Visualizer).
 */
require_once __DIR__ . '/../../core/permission.php';

$currentUser = require_login();
$pageTitle = 'Trực quan hóa thuật toán – AlgoQuest';
$activeNav = 'truc_quan';
$hideRightRail = true;
$extraCss = ['assets/css/visualizer.css'];
$extraJs = ['assets/js/visualizer.js'];
$aiContext = ['page' => 'Phòng thí nghiệm Trực quan hóa thuật toán'];
include __DIR__ . '/../../includes/header.php';
?>

<div class="aq-card" style="margin-bottom:18px;">
  <div style="display:flex;justify-content:space-between;align-items:center;flex-wrap:wrap;gap:12px;margin-bottom:14px;">
    <div>
      <h1 style="margin:0 0 4px;font-size:23px;font-weight:800;"><i class="fa-solid fa-wand-magic-sparkles" style="color:var(--accent-primary);"></i> Trực quan hóa Thuật toán</h1>
      <p style="margin:0;color:var(--text-secondary);font-size:13.5px;">Nhập dữ liệu của riêng bạn và theo dõi chính xác từng bước biến đổi trạng thái, mã nguồn và độ phức tạp.</p>
    </div>
    <div style="display:flex;align-items:center;gap:10px;flex-wrap:wrap;">
      <label style="font-size:13px;color:var(--text-secondary);">Tốc độ:
        <input type="range" id="vizSpeed" min="1" max="10" value="6" style="vertical-align:middle;">
      </label>
      <button type="button" class="btn btn-sm btn-success" id="vizStartBtn"><i class="fa-solid fa-play"></i> Bắt đầu</button>
      <button type="button" class="btn btn-sm btn-warning" id="vizPauseBtn"><i class="fa-solid fa-pause"></i> Tạm dừng</button>
      <button type="button" class="btn btn-sm btn-success" id="vizResumeBtn"><i class="fa-solid fa-play"></i> Tiếp tục</button>
      <button type="button" class="btn btn-sm btn-outline" id="vizStepBtn"><i class="fa-solid fa-forward-step"></i> Từng bước</button>
      <button type="button" class="btn btn-sm btn-danger" id="vizResetBtn"><i class="fa-solid fa-rotate-right"></i> Làm mới</button>
    </div>
  </div>

  <div class="viz-tabs">
    <button type="button" class="viz-tab-btn active" data-group="sorting">Sorting (5 thuật toán)</button>
    <button type="button" class="viz-tab-btn" data-group="searching">Searching (Linear / Binary)</button>
    <button type="button" class="viz-tab-btn" data-group="array">Mảng (Array)</button>
    <button type="button" class="viz-tab-btn" data-group="stack">Stack</button>
    <button type="button" class="viz-tab-btn" data-group="queue">Queue</button>
    <button type="button" class="viz-tab-btn" data-group="linked_list">Linked List</button>
    <button type="button" class="viz-tab-btn" data-group="tree">Tree (BST)</button>
    <button type="button" class="viz-tab-btn" data-group="graph">Graph (DFS/BFS/Dijkstra)</button>
  </div>

  <!-- Thanh điều khiển dữ liệu từng nhóm -->
  <div style="padding:12px 14px;border-radius:12px;background:var(--bg-elevated);border:1px solid var(--border-color);margin-bottom:14px;">
    <div class="viz-panel-controls" data-group="sorting">
      <div style="display:flex;gap:10px;flex-wrap:wrap;align-items:center;">
        <select id="sortAlgoSelect" class="form-select" style="width:auto;">
          <option value="bubble">Bubble Sort</option>
          <option value="selection">Selection Sort</option>
          <option value="insertion">Insertion Sort</option>
          <option value="merge">Merge Sort</option>
          <option value="quick">Quick Sort</option>
        </select>
        <input type="text" id="vizArrayInput" class="form-control" style="max-width:340px;" value="34, 12, 48, 22, 9, 41, 18" placeholder="Nhập dãy số cách nhau bởi dấu phẩy">
      </div>
    </div>

    <div class="viz-panel-controls" data-group="searching" style="display:none;">
      <div style="display:flex;gap:10px;flex-wrap:wrap;align-items:center;">
        <select id="searchAlgoSelect" class="form-select" style="width:auto;">
          <option value="linear_search">Linear Search</option>
          <option value="binary_search">Binary Search</option>
        </select>
        <input type="number" id="vizSearchTarget" class="form-control" style="width:140px;" value="22" placeholder="Giá trị cần tìm">
      </div>
    </div>

    <div class="viz-panel-controls" data-group="array" style="display:none;">
      <div style="display:flex;gap:8px;flex-wrap:wrap;align-items:center;">
        <input type="number" id="arrVal" class="form-control" style="width:110px;" value="99" placeholder="Giá trị">
        <input type="number" id="arrIdx" class="form-control" style="width:110px;" value="2" placeholder="Chỉ số">
        <button type="button" class="btn btn-sm btn-success" id="arrInsertBtn">Thêm phần tử</button>
        <button type="button" class="btn btn-sm btn-danger" id="arrDeleteBtn">Xóa vị trí</button>
        <button type="button" class="btn btn-sm btn-warning" id="arrUpdateBtn">Cập nhật</button>
        <button type="button" class="btn btn-sm btn-primary" id="arrSearchBtn">Tìm kiếm</button>
      </div>
    </div>

    <div class="viz-panel-controls" data-group="stack" style="display:none;">
      <div style="display:flex;gap:8px;flex-wrap:wrap;align-items:center;">
        <input type="number" id="stkVal" class="form-control" style="width:120px;" value="55">
        <button type="button" class="btn btn-sm btn-success" id="stkPushBtn">Push</button>
        <button type="button" class="btn btn-sm btn-danger" id="stkPopBtn">Pop</button>
        <button type="button" class="btn btn-sm btn-primary" id="stkPeekBtn">Peek</button>
      </div>
    </div>

    <div class="viz-panel-controls" data-group="queue" style="display:none;">
      <div style="display:flex;gap:8px;flex-wrap:wrap;align-items:center;">
        <input type="number" id="queVal" class="form-control" style="width:120px;" value="64">
        <button type="button" class="btn btn-sm btn-success" id="queEnqBtn">Enqueue</button>
        <button type="button" class="btn btn-sm btn-danger" id="queDeqBtn">Dequeue</button>
        <button type="button" class="btn btn-sm btn-primary" id="queFrontBtn">Front</button>
      </div>
    </div>

    <div class="viz-panel-controls" data-group="linked_list" style="display:none;">
      <div style="display:flex;gap:8px;flex-wrap:wrap;align-items:center;">
        <input type="number" id="llVal" class="form-control" style="width:120px;" value="75">
        <button type="button" class="btn btn-sm btn-success" id="llAddBtn">Thêm node</button>
        <button type="button" class="btn btn-sm btn-danger" id="llDelBtn">Xóa node</button>
        <button type="button" class="btn btn-sm btn-primary" id="llSearchBtn">Tìm node</button>
        <button type="button" class="btn btn-sm btn-warning" id="llReverseBtn">Đảo liên kết</button>
      </div>
    </div>

    <div class="viz-panel-controls" data-group="tree" style="display:none;">
      <div style="display:flex;gap:8px;flex-wrap:wrap;align-items:center;">
        <input type="number" id="bstVal" class="form-control" style="width:110px;" value="45">
        <button type="button" class="btn btn-sm btn-success" id="bstInsertBtn">Thêm BST</button>
        <button type="button" class="btn btn-sm btn-danger" id="bstDeleteBtn">Xóa BST</button>
        <button type="button" class="btn btn-sm btn-primary" id="bstSearchBtn">Tìm BST</button>
        <button type="button" class="btn btn-sm btn-outline" id="bst_preorder">Preorder</button>
        <button type="button" class="btn btn-sm btn-outline" id="bst_inorder">Inorder</button>
        <button type="button" class="btn btn-sm btn-outline" id="bst_postorder">Postorder</button>
      </div>
    </div>

    <div class="viz-panel-controls" data-group="graph" style="display:none;">
      <div style="display:flex;gap:8px;flex-wrap:wrap;align-items:center;">
        <select id="graphAlgoSelect" class="form-select" style="width:auto;">
          <option value="bfs">Duyệt BFS</option>
          <option value="dfs">Duyệt DFS</option>
          <option value="dijkstra">Ngắn nhất Dijkstra</option>
        </select>
        <label style="font-size:13px;">Đỉnh bắt đầu:
          <select id="graphStartSelect" class="form-select" style="width:auto;display:inline-block;">
            <option value="0">A</option><option value="1">B</option><option value="2">C</option>
            <option value="3">D</option><option value="4">E</option><option value="5">F</option>
          </select>
        </label>
        <button type="button" class="btn btn-sm btn-success" id="graphAddNodeBtn">+ Thêm đỉnh</button>
        <input type="number" id="edgeU" class="form-control" style="width:70px;" value="0" min="0" title="Đỉnh U (0=A, 1=B...)">
        <input type="number" id="edgeV" class="form-control" style="width:70px;" value="5" min="0" title="Đỉnh V">
        <input type="number" id="edgeW" class="form-control" style="width:75px;" value="6" min="1" title="Trọng số">
        <button type="button" class="btn btn-sm btn-success" id="graphAddEdgeBtn">+ Nối cạnh</button>
      </div>
    </div>
  </div>

  <!-- Khung hiển thị chính -->
  <div class="viz-stage" id="vizStage"></div>

  <!-- Trạng thái & Giải thích từng bước -->
  <div style="margin-top:12px;padding:10px 14px;border-radius:4px;background:var(--bg-elevated);border-left:4px solid var(--accent-primary);display:flex;justify-content:space-between;align-items:center;gap:12px;flex-wrap:wrap;">
    <div><strong>Trạng thái hiện tại:</strong> <span id="vizStepMsg">Sẵn sàng</span></div>
    <span class="aq-badge badge-info" id="vizStepCounter">Bước 1 / 1</span>
  </div>
</div>

<!-- Thông tin độ phức tạp & Mã nguồn thuật toán -->
<div class="grid-2">
  <div class="aq-card">
    <h3 class="aq-card-title" id="vizMetaTitle" style="margin-bottom:10px;">Bubble Sort</h3>
    <p style="margin:6px 0;"><strong>Độ phức tạp thời gian:</strong> <span id="vizMetaTime" style="color:var(--accent-primary);"></span></p>
    <p style="margin:6px 0;"><strong>Độ phức tạp bộ nhớ:</strong> <span id="vizMetaSpace" style="color:var(--accent-purple);"></span></p>
  </div>
  <div class="aq-card">
    <h3 class="aq-card-title" style="margin-bottom:8px;"><i class="fa-solid fa-code"></i> Mã nguồn thuật toán</h3>
    <pre id="vizMetaCode" style="margin:0;"></pre>
  </div>
</div>

<?php include __DIR__ . '/../../includes/footer.php'; ?>
