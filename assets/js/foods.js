/* FitGuide - foods.js: live search and filters for the foods page */
(function () {
  "use strict";

  var form = document.getElementById("foodForm");
  var grid = document.getElementById("foodGrid");
  if (!form || !grid) { return; }

  var qInput = document.getElementById("q");
  var sortSel = document.getElementById("sort");
  var catInput = document.getElementById("category");
  var count = document.getElementById("foodCount");
  var empty = document.getElementById("foodEmpty");
  var chips = form.querySelectorAll(".chip-btn");
  var hasDiary = grid.getAttribute("data-diary") === "1";
  var timer = null;
  var latest = 0;                 // used to ignore answers that arrive late

  function el(tag, cls, text) {
    var n = document.createElement(tag);
    if (cls) { n.className = cls; }
    if (text !== undefined) { n.textContent = text; }
    return n;
  }

  function num(n) { return String(Math.round(n * 10) / 10); }   // 5.0 -> "5", 3.5 -> "3.5"

  function macro(dotClass, letter, value) {
    var s = el("span");
    s.appendChild(el("i", "dot " + dotClass));
    s.appendChild(document.createTextNode(letter + " " + num(value) + " g"));
    return s;
  }

  // Builds one food card (text is added with textContent, so it is always safe)
  function card(f) {
    var a = el("article", "food-card");

    var head = el("div", "food-head");
    head.appendChild(el("h3", "", f.name));
    head.appendChild(el("span", "badge", f.category));
    a.appendChild(head);

    a.appendChild(el("p", "muted small", f.serving_size));

    var cal = el("div", "food-cal");
    cal.appendChild(el("strong", "", String(f.calories)));
    cal.appendChild(document.createTextNode(" kcal"));
    a.appendChild(cal);

    var m = el("div", "food-macros");
    m.appendChild(macro("dot-pro", "P", f.protein));
    m.appendChild(macro("dot-carb", "C", f.carbs));
    m.appendChild(macro("dot-fat", "F", f.fat));
    a.appendChild(m);

    if (hasDiary) {
      var link = el("a", "btn btn-outline btn-sm btn-block", "Add to diary");
      link.href = "diary.php?add=" + f.id;
      a.appendChild(link);
    }
    return a;
  }

  function render(list) {
    grid.textContent = "";
    list.forEach(function (f) { grid.appendChild(card(f)); });
    count.textContent = "Showing " + list.length + (list.length === 1 ? " food" : " foods");
    grid.hidden = list.length === 0;
    empty.hidden = list.length !== 0;
    grid.classList.remove("loading");
  }

  function currentParams() {
    var p = new URLSearchParams();
    if (qInput.value.trim() !== "") { p.set("q", qInput.value.trim()); }
    if (catInput.value !== "") { p.set("category", catInput.value); }
    if (sortSel.value !== "name") { p.set("sort", sortSel.value); }
    return p;
  }

  function run() {
    var params = currentParams();
    var qs = params.toString();
    var id = ++latest;
    grid.classList.add("loading");

    fetch("api/foods.php" + (qs ? "?" + qs : ""), {
      headers: { "Accept": "application/json" },
      credentials: "same-origin"
    })
      .then(function (r) {
        if (r.status === 401) { window.location.href = "login.php"; return null; }
        if (!r.ok) { throw new Error("bad response"); }
        return r.json();
      })
      .then(function (data) {
        if (!data || id !== latest) { return; }
        render(data.foods);
        history.replaceState(null, "", "foods.php" + (qs ? "?" + qs : ""));   // keeps the URL shareable
      })
      .catch(function () {
        grid.classList.remove("loading");
        count.textContent = "Could not load foods. Please check your connection and try again.";
      });
  }

  // Search as you type (waits 250 ms after the last key)
  qInput.addEventListener("input", function () {
    clearTimeout(timer);
    timer = setTimeout(run, 250);
  });

  sortSel.addEventListener("change", run);

  form.addEventListener("submit", function (e) {   // Enter key or the Search button
    e.preventDefault();
    run();
  });

  chips.forEach(function (chip) {
    chip.addEventListener("click", function (e) {
      e.preventDefault();
      catInput.value = chip.value;
      chips.forEach(function (c) { c.classList.toggle("active", c === chip); });
      run();
    });
  });
})();