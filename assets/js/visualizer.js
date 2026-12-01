/**
 * AlgoQuest Algorithm Visualizer Engine
 * Tạo dãy bước mô phỏng chuẩn xác theo từng thuật toán và điều khiển phát/dừng/từng bước.
 */
(function () {
  const META = {
    array: {
      title: 'Mảng một chiều (1D Array)',
      time: 'Truy cập O(1) | Thêm/Xóa giữa O(n) | Tìm tuyến tính O(n)',
      space: 'O(n)',
      code: `// Thêm vào vị trí idx: dịch phải từ cuối về idx -> O(n)
for (int i = n; i > idx; i--) a[i] = a[i - 1];
a[idx] = val; n++;`,
    },
    stack: {
      title: 'Ngăn xếp (Stack - LIFO)',
      time: 'Push O(1) | Pop O(1) | Peek O(1)',
      space: 'O(n)',
      code: `void push(int x) { st[++top] = x; }
int pop() { return st[top--]; }
int peek() { return st[top]; }`,
    },
    queue: {
      title: 'Hàng đợi (Queue - FIFO)',
      time: 'Enqueue O(1) | Dequeue O(1) | Front O(1)',
      space: 'O(n)',
      code: `void enqueue(int x) { q.push_back(x); }
void dequeue() { q.pop_front(); }
int front() { return q.front(); }`,
    },
    linked_list: {
      title: 'Danh sách liên kết đơn (Singly Linked List)',
      time: 'Chèn đầu O(1) | Tìm kiếm / Xóa giá trị O(n) | Đảo liên kết O(n)',
      space: 'O(n)',
      code: `// Đảo chiều liên kết (Reverse Linked List)
Node *prev = nullptr, *curr = head;
while (curr != nullptr) {
    Node* next = curr->next;
    curr->next = prev;
    prev = curr;
    curr = next;
}
head = prev;`,
    },
    bubble: {
      title: 'Bubble Sort (Sắp xếp nổi bọt)',
      time: 'Tốt nhất O(n) | Trung bình & Tệ nhất O(n²)',
      space: 'O(1)',
      code: `for (int i = 0; i < n - 1; i++) {
  bool swapped = false;
  for (int j = 0; j < n - 1 - i; j++) {
    if (a[j] > a[j + 1]) { swap(a[j], a[j + 1]); swapped = true; }
  }
  if (!swapped) break;
}`,
    },
    selection: {
      title: 'Selection Sort (Sắp xếp chọn)',
      time: 'Mọi trường hợp O(n²)',
      space: 'O(1)',
      code: `for (int i = 0; i < n - 1; i++) {
  int minIdx = i;
  for (int j = i + 1; j < n; j++)
    if (a[j] < a[minIdx]) minIdx = j;
  swap(a[i], a[minIdx]);
}`,
    },
    insertion: {
      title: 'Insertion Sort (Sắp xếp chèn)',
      time: 'Tốt nhất O(n) | Trung bình & Tệ nhất O(n²)',
      space: 'O(1)',
      code: `for (int i = 1; i < n; i++) {
  int key = a[i], j = i - 1;
  while (j >= 0 && a[j] > key) {
    a[j + 1] = a[j]; j--;
  }
  a[j + 1] = key;
}`,
    },
    merge: {
      title: 'Merge Sort (Sắp xếp trộn)',
      time: 'Mọi trường hợp O(n log n)',
      space: 'O(n)',
      code: `void mergeSort(int l, int r) {
  if (l >= r) return;
  int m = l + (r - l) / 2;
  mergeSort(l, m);
  mergeSort(m + 1, r);
  merge(l, m, r);
}`,
    },
    quick: {
      title: 'Quick Sort (Sắp xếp nhanh)',
      time: 'Trung bình O(n log n) | Tệ nhất O(n²)',
      space: 'O(log n)',
      code: `int partition(int l, int r) {
  int pivot = a[r], i = l - 1;
  for (int j = l; j < r; j++)
    if (a[j] <= pivot) swap(a[++i], a[j]);
  swap(a[i + 1], a[r]);
  return i + 1;
}`,
    },
    linear_search: {
      title: 'Linear Search (Tìm kiếm tuyến tính)',
      time: 'Tốt nhất O(1) | Tệ nhất O(n)',
      space: 'O(1)',
      code: `for (int i = 0; i < n; i++)
  if (a[i] == target) return i;
return -1;`,
    },
    binary_search: {
      title: 'Binary Search (Tìm kiếm nhị phân)',
      time: 'Tốt nhất O(1) | Trung bình & Tệ nhất O(log n)',
      space: 'O(1)',
      code: `int l = 0, r = n - 1;
while (l <= r) {
  int mid = l + (r - l) / 2;
  if (a[mid] == target) return mid;
  if (a[mid] < target) l = mid + 1;
  else r = mid - 1;
}`,
    },
    bst: {
      title: 'Binary Search Tree (BST)',
      time: 'Trung bình O(log n) | Cây lệch O(n)',
      space: 'O(n)',
      code: `Node* insert(Node* root, int val) {
  if (!root) return new Node(val);
  if (val < root->val) root->left = insert(root->left, val);
  else if (val > root->val) root->right = insert(root->right, val);
  return root;
}`,
    },
    graph: {
      title: 'Đồ thị (DFS, BFS & Dijkstra)',
      time: 'DFS/BFS: O(V + E) | Dijkstra: O((V + E) log V)',
      space: 'O(V + E)',
      code: `// Dijkstra từ đỉnh nguồn s
dist[s] = 0; pq.push({0, s});
while (!pq.empty()) {
  auto [d, u] = pq.top(); pq.pop();
  if (d > dist[u]) continue;
  for (auto [v, w] : adj[u])
    if (dist[u] + w < dist[v]) {
      dist[v] = dist[u] + w; pq.push({dist[v], v});
    }
}`,
    },
  };

  // State toàn cục của Visualizer
  let currentGroup = 'sorting';
  let currentAlgo = 'bubble';
  let steps = [];
  let stepIdx = 0;
  let timer = null;
  let isPaused = false;

  // Dữ liệu sống cho các CTDL tương tác
  let arrData = [24, 10, 38, 15, 42, 7];
  let stackData = [10, 25, 40];
  let queueData = [12, 28, 35];
  let llData = [15, 30, 45, 60];
  let bstRoot = null;
  let graphNodes = [
    { id: 0, label: 'A', x: 110, y: 150 },
    { id: 1, label: 'B', x: 240, y: 65 },
    { id: 2, label: 'C', x: 240, y: 240 },
    { id: 3, label: 'D', x: 400, y: 65 },
    { id: 4, label: 'E', x: 400, y: 240 },
    { id: 5, label: 'F', x: 540, y: 150 },
  ];
  let graphEdges = [
    { u: 0, v: 1, w: 4 }, { u: 0, v: 2, w: 2 },
    { u: 1, v: 2, w: 1 }, { u: 1, v: 3, w: 5 },
    { u: 2, v: 4, w: 8 }, { u: 3, v: 4, w: 2 },
    { u: 3, v: 5, w: 3 }, { u: 4, v: 5, w: 1 },
  ];

  // ---------------- BST HELPERS ----------------
  /** Chèn một giá trị mới vào cây tìm kiếm nhị phân (BST) và trả về nút gốc. */
  function bstInsert(node, val) {
    if (!node) return { val, left: null, right: null };
    if (val < node.val) node.left = bstInsert(node.left, val);
    else if (val > node.val) node.right = bstInsert(node.right, val);
    return node;
  }
  /** Sao chép sâu cấu trúc cây BST để lưu trạng thái bất biến cho từng bước mô phỏng. */
  function bstClone(node) {
    return node ? { val: node.val, left: bstClone(node.left), right: bstClone(node.right) } : null;
  }
  /** Xóa một nút có giá trị cho trước khỏi cây BST (xử lý đủ 0, 1 hoặc 2 cây con). */
  function bstDelete(node, val) {
    if (!node) return null;
    if (val < node.val) node.left = bstDelete(node.left, val);
    else if (val > node.val) node.right = bstDelete(node.right, val);
    else {
      if (!node.left) return node.right;
      if (!node.right) return node.left;
      let succ = node.right;
      while (succ.left) succ = succ.left;
      node.val = succ.val;
      node.right = bstDelete(node.right, succ.val);
    }
    return node;
  }
  /** Khôi phục cây BST về bộ dữ liệu mẫu mặc định ban đầu. */
  function resetBstDefault() {
    bstRoot = null;
    [50, 30, 70, 20, 40, 60, 80].forEach(v => { bstRoot = bstInsert(bstRoot, v); });
  }
  resetBstDefault();

  // ---------------- STEP GENERATORS ----------------
  /** Phân tích chuỗi số người dùng nhập từ ô input thành mảng số hợp lệ (tối đa 14 phần tử). */
  function parseInputArray() {
    const raw = (document.getElementById('vizArrayInput')?.value || '').trim();
    const nums = raw.split(/[\s,]+/).map(Number).filter(n => !Number.isNaN(n));
    return nums.length >= 2 ? nums.slice(0, 14) : [34, 12, 48, 22, 9, 41, 18];
  }

  /** Sinh danh sách các bước trạng thái chi tiết cho 5 thuật toán sắp xếp (Bubble, Selection, Insertion, Merge, Quick). */
  function buildSortingSteps(algo) {
    const a = parseInputArray();
    const n = a.length;
    const out = [{ type: 'bars', arr: [...a], cmp: [], swp: [], sorted: [], pivot: -1, msg: 'Khởi tạo mảng ban đầu: [' + a.join(', ') + ']' }];

    if (algo === 'bubble') {
      const sorted = [];
      for (let i = 0; i < n - 1; i++) {
        let swapped = false;
        for (let j = 0; j < n - 1 - i; j++) {
          out.push({ type: 'bars', arr: [...a], cmp: [j, j + 1], swp: [], sorted: [...sorted], pivot: -1, msg: `So sánh a[${j}]=${a[j]} và a[${j+1}]=${a[j+1]}` });
          if (a[j] > a[j + 1]) {
            [a[j], a[j + 1]] = [a[j + 1], a[j]];
            swapped = true;
            out.push({ type: 'bars', arr: [...a], cmp: [], swp: [j, j + 1], sorted: [...sorted], pivot: -1, msg: `Hoán đổi ${a[j+1]} và ${a[j]}` });
          }
        }
        sorted.push(n - 1 - i);
        if (!swapped) {
          for (let k = 0; k < n - 1 - i; k++) sorted.push(k);
          out.push({ type: 'bars', arr: [...a], cmp: [], swp: [], sorted: [...sorted], pivot: -1, msg: 'Không có hoán đổi nào ở lượt này -> Dừng sớm!' });
          break;
        }
      }
      out.push({ type: 'bars', arr: [...a], cmp: [], swp: [], sorted: Array.from({ length: n }, (_, i) => i), pivot: -1, msg: 'Hoàn tất Bubble Sort!' });
    } else if (algo === 'selection') {
      const sorted = [];
      for (let i = 0; i < n - 1; i++) {
        let minIdx = i;
        for (let j = i + 1; j < n; j++) {
          out.push({ type: 'bars', arr: [...a], cmp: [minIdx, j], swp: [], sorted: [...sorted], pivot: i, msg: `Đang tìm nhỏ nhất từ chỉ số ${i}: so sánh min=${a[minIdx]} với a[${j}]=${a[j]}` });
          if (a[j] < a[minIdx]) minIdx = j;
        }
        if (minIdx !== i) {
          [a[i], a[minIdx]] = [a[minIdx], a[i]];
          out.push({ type: 'bars', arr: [...a], cmp: [], swp: [i, minIdx], sorted: [...sorted], pivot: -1, msg: `Đổi chỗ phần tử nhỏ nhất ${a[i]} về vị trí ${i}` });
        }
        sorted.push(i);
      }
      out.push({ type: 'bars', arr: [...a], cmp: [], swp: [], sorted: Array.from({ length: n }, (_, i) => i), pivot: -1, msg: 'Hoàn tất Selection Sort!' });
    } else if (algo === 'insertion') {
      for (let i = 1; i < n; i++) {
        const key = a[i];
        let j = i - 1;
        out.push({ type: 'bars', arr: [...a], cmp: [i], swp: [], sorted: Array.from({ length: i }, (_, k) => k), pivot: i, msg: `Chọn key = a[${i}] = ${key} để chèn vào đoạn đã sắp xếp [0..${i-1}]` });
        while (j >= 0 && a[j] > key) {
          out.push({ type: 'bars', arr: [...a], cmp: [j, j + 1], swp: [], sorted: [], pivot: -1, msg: `a[${j}]=${a[j]} > ${key} -> Dịch ${a[j]} sang phải` });
          a[j + 1] = a[j];
          j--;
          out.push({ type: 'bars', arr: [...a], cmp: [], swp: [j + 1, j + 2], sorted: [], pivot: -1, msg: `Đã dịch sang phải; tiếp tục kiểm tra vị trí j=${j}` });
        }
        a[j + 1] = key;
        out.push({ type: 'bars', arr: [...a], cmp: [], swp: [], sorted: Array.from({ length: i + 1 }, (_, k) => k), pivot: -1, msg: `Chèn key=${key} vào vị trí ${j + 1}` });
      }
      out.push({ type: 'bars', arr: [...a], cmp: [], swp: [], sorted: Array.from({ length: n }, (_, i) => i), pivot: -1, msg: 'Hoàn tất Insertion Sort!' });
    } else if (algo === 'merge') {
      /** Đệ quy chia mảng và trộn hai nửa đã sắp xếp cho Merge Sort. */
      function ms(l, r) {
        if (l >= r) return;
        const m = Math.floor((l + r) / 2);
        ms(l, m);
        ms(m + 1, r);
        const left = a.slice(l, m + 1);
        const right = a.slice(m + 1, r + 1);
        let i = 0, j = 0, k = l;
        out.push({ type: 'bars', arr: [...a], cmp: [l, r], swp: [], sorted: [], pivot: m, msg: `Trộn hai nửa [${l}..${m}] và [${m+1}..${r}]` });
        while (i < left.length && j < right.length) {
          if (left[i] <= right[j]) a[k++] = left[i++];
          else a[k++] = right[j++];
          out.push({ type: 'bars', arr: [...a], cmp: [], swp: [k - 1], sorted: [], pivot: -1, msg: `Đưa ${a[k-1]} vào vị trí ${k-1}` });
        }
        while (i < left.length) { a[k++] = left[i++]; out.push({ type: 'bars', arr: [...a], cmp: [], swp: [k - 1], sorted: [], pivot: -1, msg: `Đưa phần còn lại bên trái ${a[k-1]} vào ${k-1}` }); }
        while (j < right.length) { a[k++] = right[j++]; out.push({ type: 'bars', arr: [...a], cmp: [], swp: [k - 1], sorted: [], pivot: -1, msg: `Đưa phần còn lại bên phải ${a[k-1]} vào ${k-1}` }); }
      }
      ms(0, n - 1);
      out.push({ type: 'bars', arr: [...a], cmp: [], swp: [], sorted: Array.from({ length: n }, (_, i) => i), pivot: -1, msg: 'Hoàn tất Merge Sort!' });
    } else if (algo === 'quick') {
      const fixed = new Set();
      /** Đệ quy phân hoạch theo phần tử chốt (Pivot) và ghi nhận từng bước Quick Sort. */
      function qs(l, r) {
        if (l > r) return;
        if (l === r) { fixed.add(l); return; }
        const pivot = a[r];
        let i = l - 1;
        out.push({ type: 'bars', arr: [...a], cmp: [], swp: [], sorted: [...fixed], pivot: r, msg: `Phân hoạch [${l}..${r}] với Pivot = a[${r}] = ${pivot}` });
        for (let j = l; j < r; j++) {
          out.push({ type: 'bars', arr: [...a], cmp: [j], swp: [], sorted: [...fixed], pivot: r, msg: `So sánh a[${j}]=${a[j]} với Pivot=${pivot}` });
          if (a[j] <= pivot) {
            i++;
            if (i !== j) {
              [a[i], a[j]] = [a[j], a[i]];
              out.push({ type: 'bars', arr: [...a], cmp: [], swp: [i, j], sorted: [...fixed], pivot: r, msg: `a[${j}] <= Pivot -> Hoán đổi vị trí ${i} và ${j}` });
            }
          }
        }
        [a[i + 1], a[r]] = [a[r], a[i + 1]];
        fixed.add(i + 1);
        out.push({ type: 'bars', arr: [...a], cmp: [], swp: [i + 1, r], sorted: [...fixed], pivot: i + 1, msg: `Đưa Pivot=${pivot} về đúng vị trí cố định ${i + 1}` });
        qs(l, i);
        qs(i + 2, r);
      }
      qs(0, n - 1);
      out.push({ type: 'bars', arr: [...a], cmp: [], swp: [], sorted: Array.from({ length: n }, (_, i) => i), pivot: -1, msg: 'Hoàn tất Quick Sort!' });
    }
    return out;
  }

  /** Sinh từng bước mô phỏng cho thuật toán tìm kiếm tuần tự (Linear Search) hoặc nhị phân (Binary Search). */
  function buildSearchSteps(algo) {
    let a = parseInputArray();
    const target = Number(document.getElementById('vizSearchTarget')?.value || a[Math.floor(a.length / 2)]);
    const out = [];
    if (algo === 'linear_search') {
      out.push({ type: 'cells', arr: [...a], active: [], found: -1, dim: [], msg: `Linear Search tìm giá trị ${target} từ đầu mảng` });
      for (let i = 0; i < a.length; i++) {
        out.push({ type: 'cells', arr: [...a], active: [i], found: -1, dim: [], msg: `Kiểm tra chỉ số ${i}: a[${i}] = ${a[i]} ${a[i] === target ? '==' : '!='} ${target}` });
        if (a[i] === target) {
          out.push({ type: 'cells', arr: [...a], active: [], found: i, dim: [], msg: `Tìm thấy ${target} tại chỉ số ${i}!` });
          return out;
        }
      }
      out.push({ type: 'cells', arr: [...a], active: [], found: -1, dim: [], msg: `Không tìm thấy ${target} trong mảng.` });
    } else {
      a.sort((x, y) => x - y);
      out.push({ type: 'cells', arr: [...a], active: [], found: -1, dim: [], msg: `Binary Search (tự động sắp xếp tăng dần): tìm ${target}` });
      let l = 0, r = a.length - 1;
      while (l <= r) {
        const mid = Math.floor((l + r) / 2);
        const dim = [];
        for (let k = 0; k < a.length; k++) if (k < l || k > r) dim.push(k);
        out.push({ type: 'cells', arr: [...a], active: [l, mid, r], found: -1, dim, msg: `Khoảng [${l}..${r}], mid = ${mid} (a[mid] = ${a[mid]})` });
        if (a[mid] === target) {
          out.push({ type: 'cells', arr: [...a], active: [], found: mid, dim, msg: `Tìm thấy ${target} tại chỉ số ${mid}!` });
          return out;
        }
        if (a[mid] < target) l = mid + 1;
        else r = mid - 1;
      }
      out.push({ type: 'cells', arr: [...a], active: [], found: -1, dim: Array.from({ length: a.length }, (_, i) => i), msg: `Không tìm thấy ${target} trong mảng.` });
    }
    return out;
  }

  /** Sinh từng bước duyệt cây BST theo thứ tự Preorder, Inorder hoặc Postorder. */
  function buildBstTraversalSteps(mode) {
    const out = [];
    const visited = [];
    /** Hàm đệ quy duyệt cây BST và ghi lại thứ tự thăm nút theo chế độ đang chọn. */
    function traverse(node) {
      if (!node) return;
      if (mode === 'preorder') {
        visited.push(node.val);
        out.push({ type: 'bst', root: bstClone(bstRoot), highlight: node.val, visited: [...visited], msg: `Preorder (NLR): Thăm nút ${node.val} -> [${visited.join(', ')}]` });
      }
      traverse(node.left);
      if (mode === 'inorder') {
        visited.push(node.val);
        out.push({ type: 'bst', root: bstClone(bstRoot), highlight: node.val, visited: [...visited], msg: `Inorder (LNR): Thăm nút ${node.val} -> [${visited.join(', ')}]` });
      }
      traverse(node.right);
      if (mode === 'postorder') {
        visited.push(node.val);
        out.push({ type: 'bst', root: bstClone(bstRoot), highlight: node.val, visited: [...visited], msg: `Postorder (LRN): Thăm nút ${node.val} -> [${visited.join(', ')}]` });
      }
    }
    traverse(bstRoot);
    if (!out.length) out.push({ type: 'bst', root: null, highlight: null, visited: [], msg: 'Cây BST hiện đang rỗng.' });
    else out.push({ type: 'bst', root: bstClone(bstRoot), highlight: null, visited: [...visited], msg: `Hoàn tất duyệt ${mode.toUpperCase()}: ${visited.join(' -> ')}` });
    return out;
  }

  /** Sinh chuỗi bước mô phỏng cho các thuật toán đồ thị BFS, DFS và đường đi ngắn nhất Dijkstra. */
  function buildGraphAlgoSteps(mode, startId = 0) {
    const n = graphNodes.length;
    const adj = Array.from({ length: n }, () => []);
    graphEdges.forEach(e => {
      if (e.u < n && e.v < n) {
        adj[e.u].push({ to: e.v, w: e.w });
        adj[e.v].push({ to: e.u, w: e.w });
      }
    });
    const out = [];
    if (mode === 'bfs') {
      const vis = new Set([startId]);
      const q = [startId];
      const order = [];
      out.push({ type: 'graph', active: startId, visited: [...vis], dist: null, msg: `BFS bắt đầu từ đỉnh ${graphNodes[startId].label}, đưa vào Queue` });
      while (q.length) {
        const u = q.shift();
        order.push(graphNodes[u].label);
        out.push({ type: 'graph', active: u, visited: [...vis], dist: null, msg: `Lấy ${graphNodes[u].label} khỏi Queue (Thứ tự: ${order.join(' -> ')})` });
        for (const nb of adj[u]) {
          if (!vis.has(nb.to)) {
            vis.add(nb.to);
            q.push(nb.to);
            out.push({ type: 'graph', active: nb.to, visited: [...vis], dist: null, msg: `Thăm đỉnh kề ${graphNodes[nb.to].label} và đẩy vào Queue` });
          }
        }
      }
      out.push({ type: 'graph', active: null, visited: [...vis], dist: null, msg: `Hoàn tất BFS: ${order.join(' -> ')}` });
    } else if (mode === 'dfs') {
      const vis = new Set();
      const order = [];
      /** Hàm đệ quy duyệt sâu (DFS) trên đồ thị từ đỉnh u. */
      function dfs(u) {
        vis.add(u);
        order.push(graphNodes[u].label);
        out.push({ type: 'graph', active: u, visited: [...vis], dist: null, msg: `DFS thăm đỉnh ${graphNodes[u].label} (Thứ tự: ${order.join(' -> ')})` });
        for (const nb of adj[u]) {
          if (!vis.has(nb.to)) dfs(nb.to);
        }
      }
      dfs(startId);
      out.push({ type: 'graph', active: null, visited: [...vis], dist: null, msg: `Hoàn tất DFS: ${order.join(' -> ')}` });
    } else if (mode === 'dijkstra') {
      const dist = Array(n).fill(Infinity);
      const done = new Set();
      dist[startId] = 0;
      out.push({ type: 'graph', active: startId, visited: [], dist: [...dist], msg: `Dijkstra khởi tạo dist[${graphNodes[startId].label}] = 0, các đỉnh khác = ∞` });
      for (let iter = 0; iter < n; iter++) {
        let u = -1;
        for (let i = 0; i < n; i++) {
          if (!done.has(i) && (u === -1 || dist[i] < dist[u])) u = i;
        }
        if (u === -1 || dist[u] === Infinity) break;
        done.add(u);
        out.push({ type: 'graph', active: u, visited: [...done], dist: [...dist], msg: `Chốt đỉnh ${graphNodes[u].label} với khoảng cách ngắn nhất = ${dist[u]}` });
        for (const nb of adj[u]) {
          if (dist[u] + nb.w < dist[nb.to]) {
            dist[nb.to] = dist[u] + nb.w;
            out.push({ type: 'graph', active: nb.to, visited: [...done], dist: [...dist], msg: `Nới lỏng cạnh (${graphNodes[u].label}, ${graphNodes[nb.to].label}, w=${nb.w}) -> dist[${graphNodes[nb.to].label}] = ${dist[nb.to]}` });
          }
        }
      }
      out.push({ type: 'graph', active: null, visited: [...done], dist: [...dist], msg: `Hoàn tất Dijkstra từ ${graphNodes[startId].label}!` });
    }
    return out;
  }

  // ---------------- RENDERER ----------------
  /** Kết xuất giao diện trực quan hóa cho một bước (step) lên sân khấu dựa theo loại cấu trúc dữ liệu. */
  function renderStep(step) {
    const stage = document.getElementById('vizStage');
    const msgEl = document.getElementById('vizStepMsg');
    const counterEl = document.getElementById('vizStepCounter');
    if (!stage || !step) return;

    msgEl.textContent = step.msg || '';
    counterEl.textContent = `Bước ${Math.min(stepIdx + 1, steps.length)} / ${steps.length}`;

    if (step.type === 'bars') {
      const maxVal = Math.max(...step.arr, 1);
      stage.innerHTML = `<div class="viz-bars-wrap">${step.arr.map((v, i) => {
        const cls = ['viz-bar'];
        if (step.sorted?.includes(i)) cls.push('sorted');
        if (step.pivot === i) cls.push('pivot');
        if (step.cmp?.includes(i)) cls.push('comparing');
        if (step.swp?.includes(i)) cls.push('swapping');
        const h = Math.max(30, Math.round((v / maxVal) * 210));
        return `<div class="${cls.join(' ')}" style="height:${h}px">${v}</div>`;
      }).join('')}</div>`;
    } else if (step.type === 'cells') {
      stage.innerHTML = `<div class="viz-array-wrap">${step.arr.map((v, i) => {
        const cls = ['viz-cell'];
        if (step.found === i) cls.push('found');
        else if (step.active?.includes(i)) cls.push('active');
        else if (step.dim?.includes(i)) cls.push('dim');
        return `<div class="${cls.join(' ')}"><div>${v}</div><div class="viz-cell-idx">[${i}]</div></div>`;
      }).join('')}</div>`;
    } else if (step.type === 'stack') {
      stage.innerHTML = `<div style="text-align:center;">
        <div style="font-size:12px;color:var(--text-muted);margin-bottom:6px;">TOP &darr;</div>
        <div class="viz-stack-box">${step.arr.map((v, idx) => `<div class="viz-stack-item" style="${idx === step.arr.length - 1 && step.highlightTop ? 'border:2px solid var(--accent-warning);' : ''}">${v}</div>`).join('')}</div>
      </div>`;
    } else if (step.type === 'queue') {
      stage.innerHTML = `<div style="text-align:center;width:100%;">
        <div style="display:flex;justify-content:space-between;font-size:12px;color:var(--text-muted);margin-bottom:6px;"><span>&larr; FRONT (Dequeue)</span><span>REAR (Enqueue) &larr;</span></div>
        <div class="viz-queue-box">${step.arr.map((v, idx) => `<div class="viz-queue-item" style="${idx === 0 && step.highlightFront ? 'border:2px solid #fbbf24;' : ''}">${v}</div>`).join('')}</div>
      </div>`;
    } else if (step.type === 'll') {
      if (!step.arr.length) {
        stage.innerHTML = '<div style="color:var(--text-muted);">HEAD &rarr; NULL (Danh sách rỗng)</div>';
        return;
      }
      stage.innerHTML = `<div class="viz-ll-wrap">
        <span class="aq-badge badge-info">HEAD</span>
        ${step.arr.map((v, i) => `
          <div class="viz-ll-node ${step.found === i ? 'found' : (step.active === i ? 'highlight' : '')}">
            <div class="viz-ll-val">${v}</div>
            <div class="viz-ll-ptr">${step.reversed ? 'prev' : 'next'}</div>
          </div>
          <span class="viz-ll-arrow">&rarr;</span>
        `).join('')}
        <span class="aq-badge">NULL</span>
      </div>`;
    } else if (step.type === 'bst') {
      renderBstSvg(stage, step);
    } else if (step.type === 'graph') {
      renderGraphSvg(stage, step);
    }
  }

  /** Tính tọa độ và vẽ cây tìm kiếm nhị phân (BST) bằng SVG kèm màu trạng thái nút. */
  function renderBstSvg(stage, step) {
    if (!step.root) {
      stage.innerHTML = '<div style="color:var(--text-muted);">Cây BST đang rỗng. Hãy thêm node!</div>';
      return;
    }
    const nodes = [];
    const lines = [];
    /** Tính đệ quy tọa độ (x, y) cho từng nút và cạnh nối trong sơ đồ SVG cây BST. */
    function layout(node, x, y, dx) {
      if (!node) return;
      nodes.push({ val: node.val, x, y });
      if (node.left) {
        lines.push({ x1: x, y1: y, x2: x - dx, y2: y + 66 });
        layout(node.left, x - dx, y + 66, Math.max(36, dx * 0.52));
      }
      if (node.right) {
        lines.push({ x1: x, y1: y, x2: x + dx, y2: y + 66 });
        layout(node.right, x + dx, y + 66, Math.max(36, dx * 0.52));
      }
    }
    layout(step.root, 320, 38, 135);
    stage.innerHTML = `<svg class="viz-svg" viewBox="0 0 640 310">
      ${lines.map(l => `<line x1="${l.x1}" y1="${l.y1}" x2="${l.x2}" y2="${l.y2}" stroke="#475569" stroke-width="2.5" />`).join('')}
      ${nodes.map(nd => {
        const isHl = step.highlight === nd.val;
        const isVis = step.visited?.includes(nd.val);
        const fill = isHl ? '#f0b232' : (isVis ? '#23a55a' : '#5865f2');
        return `<g>
          <circle cx="${nd.x}" cy="${nd.y}" r="21" fill="${fill}" stroke="#fff" stroke-width="2" />
          <text x="${nd.x}" y="${nd.y + 5}" text-anchor="middle" fill="#fff" font-weight="700" font-size="14">${nd.val}</text>
        </g>`;
      }).join('')}
    </svg>`;
  }

  /** Vẽ đồ thị đỉnh, cạnh có trọng số và bảng khoảng cách dist[] của Dijkstra bằng SVG. */
  function renderGraphSvg(stage, step) {
    const distBadges = step.dist
      ? `<div style="position:absolute;bottom:10px;left:12px;right:12px;display:flex;gap:8px;flex-wrap:wrap;justify-content:center;">
          ${graphNodes.map((nd, i) => `<span class="aq-badge badge-info">dist[${nd.label}] = ${step.dist[i] === Infinity ? '∞' : step.dist[i]}</span>`).join('')}
        </div>`
      : '';
    stage.innerHTML = `<svg class="viz-svg" viewBox="0 0 650 300">
      ${graphEdges.map(e => {
        const a = graphNodes[e.u], b = graphNodes[e.v];
        if (!a || !b) return '';
        const mx = (a.x + b.x) / 2, my = (a.y + b.y) / 2;
        return `<g>
          <line x1="${a.x}" y1="${a.y}" x2="${b.x}" y2="${b.y}" stroke="#64748b" stroke-width="2.5" />
          <rect x="${mx - 11}" y="${my - 10}" width="22" height="20" rx="6" fill="#1e293b" stroke="#475569" />
          <text x="${mx}" y="${my + 4}" text-anchor="middle" fill="#fbbf24" font-size="12" font-weight="700">${e.w}</text>
        </g>`;
      }).join('')}
      ${graphNodes.map(nd => {
        const isAct = step.active === nd.id;
        const isVis = step.visited?.includes(nd.id);
        const fill = isAct ? '#f0b232' : (isVis ? '#23a55a' : '#5865f2');
        return `<g>
          <circle cx="${nd.x}" cy="${nd.y}" r="22" fill="${fill}" stroke="#fff" stroke-width="2" />
          <text x="${nd.x}" y="${nd.y + 5}" text-anchor="middle" fill="#fff" font-weight="800" font-size="14">${nd.label}</text>
        </g>`;
      }).join('')}
    </svg>${distBadges}`;
  }

  // ---------------- PLAYER CONTROLS ----------------
  /** Dừng bộ đếm thời gian phát tự động mô phỏng từng bước. */
  function stopTimer() {
    if (timer) { clearInterval(timer); timer = null; }
  }

  /** Quy đổi giá trị thanh trượt tốc độ thành khoảng trễ (ms) giữa các bước. */
  function getDelay() {
    const speed = Number(document.getElementById('vizSpeed')?.value || 5);
    return Math.max(80, 1100 - speed * 100);
  }

  /** Bắt đầu phát tuần tự các bước trực quan hóa theo tốc độ hiện tại. */
  function play() {
    if (!steps.length) return;
    isPaused = false;
    stopTimer();
    timer = setInterval(() => {
      if (stepIdx < steps.length - 1) {
        stepIdx++;
        renderStep(steps[stepIdx]);
      } else {
        stopTimer();
      }
    }, getDelay());
  }

  /** Hiển thị tiêu đề, độ phức tạp thời gian/bộ nhớ và đoạn mã mẫu của thuật toán đang chọn. */
  function setMeta(key) {
    const m = META[key] || META.bubble;
    document.getElementById('vizMetaTitle').textContent = m.title;
    document.getElementById('vizMetaTime').textContent = m.time;
    document.getElementById('vizMetaSpace').textContent = m.space;
    document.getElementById('vizMetaCode').textContent = m.code;
  }

  /** Chuyển đổi nhóm cấu trúc dữ liệu/thuật toán và khởi tạo lại bộ bước mô phỏng tương ứng. */
  function switchGroup(group) {
    stopTimer();
    currentGroup = group;
    document.querySelectorAll('.viz-tab-btn').forEach(b => b.classList.toggle('active', b.dataset.group === group));
    document.querySelectorAll('.viz-panel-controls').forEach(p => p.style.display = (p.dataset.group === group ? 'block' : 'none'));

    if (group === 'sorting') {
      currentAlgo = document.getElementById('sortAlgoSelect').value;
      setMeta(currentAlgo);
      steps = buildSortingSteps(currentAlgo);
    } else if (group === 'searching') {
      currentAlgo = document.getElementById('searchAlgoSelect').value;
      setMeta(currentAlgo);
      steps = buildSearchSteps(currentAlgo);
    } else if (group === 'array') {
      setMeta('array');
      steps = [{ type: 'cells', arr: [...arrData], active: [], found: -1, dim: [], msg: 'Mảng hiện tại: [' + arrData.join(', ') + ']' }];
    } else if (group === 'stack') {
      setMeta('stack');
      steps = [{ type: 'stack', arr: [...stackData], msg: 'Stack sẵn sàng (đỉnh = ' + (stackData[stackData.length - 1] ?? 'rỗng') + ')' }];
    } else if (group === 'queue') {
      setMeta('queue');
      steps = [{ type: 'queue', arr: [...queueData], msg: 'Queue sẵn sàng (đầu = ' + (queueData[0] ?? 'rỗng') + ')' }];
    } else if (group === 'linked_list') {
      setMeta('linked_list');
      steps = [{ type: 'll', arr: [...llData], msg: 'Danh sách liên kết đơn hiện tại' }];
    } else if (group === 'tree') {
      setMeta('bst');
      steps = [{ type: 'bst', root: bstClone(bstRoot), highlight: null, visited: [], msg: 'Cây tìm kiếm nhị phân (BST) sẵn sàng' }];
    } else if (group === 'graph') {
      setMeta('graph');
      steps = [{ type: 'graph', active: null, visited: [], dist: null, msg: 'Đồ thị vô hướng có trọng số sẵn sàng' }];
    }
    stepIdx = 0;
    renderStep(steps[0]);
  }

  document.addEventListener('DOMContentLoaded', () => {
    document.querySelectorAll('.viz-tab-btn').forEach(b => b.addEventListener('click', () => switchGroup(b.dataset.group)));

    document.getElementById('vizStartBtn')?.addEventListener('click', () => {
      if (currentGroup === 'sorting') steps = buildSortingSteps(document.getElementById('sortAlgoSelect').value);
      else if (currentGroup === 'searching') steps = buildSearchSteps(document.getElementById('searchAlgoSelect').value);
      else if (currentGroup === 'graph') steps = buildGraphAlgoSteps(document.getElementById('graphAlgoSelect').value, Number(document.getElementById('graphStartSelect').value || 0));
      stepIdx = 0;
      renderStep(steps[0]);
      play();
    });

    document.getElementById('vizPauseBtn')?.addEventListener('click', () => { isPaused = true; stopTimer(); });
    document.getElementById('vizResumeBtn')?.addEventListener('click', () => { if (isPaused || !timer) play(); });
    document.getElementById('vizStepBtn')?.addEventListener('click', () => {
      stopTimer();
      if (stepIdx < steps.length - 1) { stepIdx++; renderStep(steps[stepIdx]); }
    });
    document.getElementById('vizResetBtn')?.addEventListener('click', () => switchGroup(currentGroup));

    document.getElementById('sortAlgoSelect')?.addEventListener('change', () => switchGroup('sorting'));
    document.getElementById('searchAlgoSelect')?.addEventListener('change', () => switchGroup('searching'));

    // Array actions
    document.getElementById('arrInsertBtn')?.addEventListener('click', () => {
      const v = Number(document.getElementById('arrVal').value || 0);
      const idx = Math.max(0, Math.min(arrData.length, Number(document.getElementById('arrIdx').value || arrData.length)));
      arrData.splice(idx, 0, v);
      steps = [{ type: 'cells', arr: [...arrData], active: [idx], found: -1, dim: [], msg: `Đã thêm ${v} vào chỉ số ${idx} (dịch các phần tử sau sang phải)` }];
      stepIdx = 0; renderStep(steps[0]);
    });
    document.getElementById('arrDeleteBtn')?.addEventListener('click', () => {
      const idx = Number(document.getElementById('arrIdx').value || 0);
      if (idx < 0 || idx >= arrData.length) return;
      const removed = arrData.splice(idx, 1)[0];
      steps = [{ type: 'cells', arr: [...arrData], active: [], found: -1, dim: [], msg: `Đã xóa phần tử ${removed} tại chỉ số ${idx}` }];
      stepIdx = 0; renderStep(steps[0]);
    });
    document.getElementById('arrUpdateBtn')?.addEventListener('click', () => {
      const v = Number(document.getElementById('arrVal').value || 0);
      const idx = Number(document.getElementById('arrIdx').value || 0);
      if (idx < 0 || idx >= arrData.length) return;
      arrData[idx] = v;
      steps = [{ type: 'cells', arr: [...arrData], active: [], found: idx, dim: [], msg: `Cập nhật a[${idx}] = ${v} trong O(1)` }];
      stepIdx = 0; renderStep(steps[0]);
    });
    document.getElementById('arrSearchBtn')?.addEventListener('click', () => {
      const v = Number(document.getElementById('arrVal').value || 0);
      const out = [];
      for (let i = 0; i < arrData.length; i++) {
        out.push({ type: 'cells', arr: [...arrData], active: [i], found: -1, dim: [], msg: `Kiểm tra a[${i}] = ${arrData[i]}` });
        if (arrData[i] === v) { out.push({ type: 'cells', arr: [...arrData], active: [], found: i, dim: [], msg: `Tìm thấy ${v} tại chỉ số ${i}!` }); break; }
      }
      steps = out; stepIdx = 0; renderStep(steps[0]); play();
    });

    // Stack actions
    document.getElementById('stkPushBtn')?.addEventListener('click', () => {
      const v = Number(document.getElementById('stkVal').value || 0);
      stackData.push(v);
      steps = [{ type: 'stack', arr: [...stackData], highlightTop: true, msg: `Push(${v}) vào đỉnh Stack` }];
      stepIdx = 0; renderStep(steps[0]);
    });
    document.getElementById('stkPopBtn')?.addEventListener('click', () => {
      const popped = stackData.pop();
      steps = [{ type: 'stack', arr: [...stackData], msg: popped !== undefined ? `Pop() lấy ra ${popped} từ đỉnh` : 'Stack rỗng!' }];
      stepIdx = 0; renderStep(steps[0]);
    });
    document.getElementById('stkPeekBtn')?.addEventListener('click', () => {
      steps = [{ type: 'stack', arr: [...stackData], highlightTop: true, msg: stackData.length ? `Peek(): phần tử đỉnh là ${stackData[stackData.length - 1]}` : 'Stack rỗng!' }];
      stepIdx = 0; renderStep(steps[0]);
    });

    // Queue actions
    document.getElementById('queEnqBtn')?.addEventListener('click', () => {
      const v = Number(document.getElementById('queVal').value || 0);
      queueData.push(v);
      steps = [{ type: 'queue', arr: [...queueData], msg: `Enqueue(${v}) vào cuối hàng đợi` }];
      stepIdx = 0; renderStep(steps[0]);
    });
    document.getElementById('queDeqBtn')?.addEventListener('click', () => {
      const v = queueData.shift();
      steps = [{ type: 'queue', arr: [...queueData], msg: v !== undefined ? `Dequeue() xử lý phần tử đầu ${v}` : 'Hàng đợi rỗng!' }];
      stepIdx = 0; renderStep(steps[0]);
    });
    document.getElementById('queFrontBtn')?.addEventListener('click', () => {
      steps = [{ type: 'queue', arr: [...queueData], highlightFront: true, msg: queueData.length ? `Front(): phần tử đầu là ${queueData[0]}` : 'Hàng đợi rỗng!' }];
      stepIdx = 0; renderStep(steps[0]);
    });

    // Linked List actions
    document.getElementById('llAddBtn')?.addEventListener('click', () => {
      const v = Number(document.getElementById('llVal').value || 0);
      llData.push(v);
      steps = [{ type: 'll', arr: [...llData], active: llData.length - 1, msg: `Chèn node ${v} vào cuối danh sách` }];
      stepIdx = 0; renderStep(steps[0]);
    });
    document.getElementById('llDelBtn')?.addEventListener('click', () => {
      const v = Number(document.getElementById('llVal').value || 0);
      const pos = llData.indexOf(v);
      if (pos !== -1) llData.splice(pos, 1);
      steps = [{ type: 'll', arr: [...llData], msg: pos !== -1 ? `Đã xóa node ${v} và nối lại con trỏ next` : `Không tìm thấy node ${v}` }];
      stepIdx = 0; renderStep(steps[0]);
    });
    document.getElementById('llSearchBtn')?.addEventListener('click', () => {
      const v = Number(document.getElementById('llVal').value || 0);
      const out = [];
      for (let i = 0; i < llData.length; i++) {
        out.push({ type: 'll', arr: [...llData], active: i, msg: `Duyệt node ${i}: giá trị ${llData[i]}` });
        if (llData[i] === v) { out.push({ type: 'll', arr: [...llData], found: i, msg: `Tìm thấy node ${v} tại vị trí ${i}!` }); break; }
      }
      steps = out.length ? out : [{ type: 'll', arr: [...llData], msg: 'Danh sách rỗng' }];
      stepIdx = 0; renderStep(steps[0]); play();
    });
    document.getElementById('llReverseBtn')?.addEventListener('click', () => {
      llData.reverse();
      steps = [{ type: 'll', arr: [...llData], reversed: true, msg: 'Đã đảo chiều toàn bộ liên kết next của danh sách!' }];
      stepIdx = 0; renderStep(steps[0]);
    });

    // BST actions
    document.getElementById('bstInsertBtn')?.addEventListener('click', () => {
      const v = Number(document.getElementById('bstVal').value || 0);
      bstRoot = bstInsert(bstRoot, v);
      steps = [{ type: 'bst', root: bstClone(bstRoot), highlight: v, visited: [], msg: `Đã chèn nút ${v} vào BST` }];
      stepIdx = 0; renderStep(steps[0]);
    });
    document.getElementById('bstDeleteBtn')?.addEventListener('click', () => {
      const v = Number(document.getElementById('bstVal').value || 0);
      bstRoot = bstDelete(bstRoot, v);
      steps = [{ type: 'bst', root: bstClone(bstRoot), highlight: null, visited: [], msg: `Đã xóa nút ${v} (nếu tồn tại) khỏi BST` }];
      stepIdx = 0; renderStep(steps[0]);
    });
    document.getElementById('bstSearchBtn')?.addEventListener('click', () => {
      const v = Number(document.getElementById('bstVal').value || 0);
      const out = [];
      let cur = bstRoot;
      while (cur) {
        out.push({ type: 'bst', root: bstClone(bstRoot), highlight: cur.val, visited: [], msg: `So sánh ${v} với nút ${cur.val}` });
        if (v === cur.val) { out.push({ type: 'bst', root: bstClone(bstRoot), highlight: cur.val, visited: [cur.val], msg: `Tìm thấy ${v} trong BST!` }); break; }
        cur = v < cur.val ? cur.left : cur.right;
      }
      if (!cur) out.push({ type: 'bst', root: bstClone(bstRoot), highlight: null, visited: [], msg: `Không tìm thấy ${v} trong BST.` });
      steps = out; stepIdx = 0; renderStep(steps[0]); play();
    });
    ['preorder', 'inorder', 'postorder'].forEach(mode => {
      document.getElementById('bst_' + mode)?.addEventListener('click', () => {
        steps = buildBstTraversalSteps(mode);
        stepIdx = 0; renderStep(steps[0]); play();
      });
    });

    // Graph actions
    document.getElementById('graphAddNodeBtn')?.addEventListener('click', () => {
      if (graphNodes.length >= 10) return AlgoQuest.alert('Tối đa 10 đỉnh để hiển thị rõ nét.');
      const id = graphNodes.length;
      const label = String.fromCharCode(65 + id);
      const angle = (id * 2.2);
      graphNodes.push({ id, label, x: Math.round(320 + 180 * Math.cos(angle)), y: Math.round(150 + 100 * Math.sin(angle)) });
      const sel = document.getElementById('graphStartSelect');
      if (sel) sel.innerHTML = graphNodes.map(n => `<option value="${n.id}">${n.label}</option>`).join('');
      steps = [{ type: 'graph', active: id, visited: [], dist: null, msg: `Đã thêm đỉnh ${label}` }];
      stepIdx = 0; renderStep(steps[0]);
    });
    document.getElementById('graphAddEdgeBtn')?.addEventListener('click', () => {
      const u = Number(document.getElementById('edgeU').value || 0);
      const v = Number(document.getElementById('edgeV').value || 1);
      const w = Math.max(1, Number(document.getElementById('edgeW').value || 1));
      if (u === v || u >= graphNodes.length || v >= graphNodes.length) return;
      graphEdges.push({ u, v, w });
      steps = [{ type: 'graph', active: null, visited: [], dist: null, msg: `Đã nối cạnh (${graphNodes[u].label}, ${graphNodes[v].label}) trọng số ${w}` }];
      stepIdx = 0; renderStep(steps[0]);
    });

    switchGroup('sorting');
  });
})();
