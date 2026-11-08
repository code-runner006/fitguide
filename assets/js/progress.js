/* FitGuide - progress.js: delete confirmation and the weight chart (plain SVG, no libraries) */
(function () {
  "use strict";

  /* ---------- Ask before deleting an entry ---------- */
  document.querySelectorAll("form[data-delete]").forEach(function (f) {
    f.addEventListener("submit", function (e) {
      if (!window.confirm("Remove this weight entry?")) { e.preventDefault(); }
    });
  });

  var box = document.getElementById("weightChart");
  var tip = document.getElementById("chartTip");
  if (!box || !tip) { return; }

  var points = [];
  try { points = JSON.parse(box.getAttribute("data-points") || "[]"); } catch (err) { points = []; }
  if (!points.length) { return; }

  var NS = "http://www.w3.org/2000/svg";
  var DAY = 86400000;
  var MONTHS = ["Jan", "Feb", "Mar", "Apr", "May", "Jun", "Jul", "Aug", "Sep", "Oct", "Nov", "Dec"];

  function svg(name, attrs) {
    var n = document.createElementNS(NS, name);
    Object.keys(attrs).forEach(function (k) { n.setAttribute(k, attrs[k]); });
    return n;
  }

  function parseDate(s) {                     // "2026-11-07" -> milliseconds
    var p = s.split("-");
    return new Date(+p[0], +p[1] - 1, +p[2]).getTime();
  }

  function fmtDate(t, withYear) {
    var d = new Date(t);
    return d.getDate() + " " + MONTHS[d.getMonth()] + (withYear ? " " + d.getFullYear() : "");
  }

  function r1(n) { return String(Math.round(n * 10) / 10); }

  var data = points.map(function (p) { return { t: parseDate(p.d), w: p.w }; });

  function draw() {
    var W = Math.max(box.clientWidth, 280);
    var H = 280;
    var m = { l: 46, r: 18, t: 16, b: 34 };
    var iw = W - m.l - m.r;
    var ih = H - m.t - m.b;

    var minT = data[0].t;
    var maxT = data[data.length - 1].t;
    if (minT === maxT) { minT -= DAY; maxT += DAY; }          // a single point sits in the middle

    var ws = data.map(function (d) { return d.w; });
    var lo = Math.min.apply(null, ws);
    var hi = Math.max.apply(null, ws);
    var pad = Math.max((hi - lo) * 0.25, 1);
    var yMin = Math.floor(lo - pad);
    var yMax = Math.ceil(hi + pad);

    function X(t) { return m.l + (t - minT) / (maxT - minT) * iw; }
    function Y(w) { return m.t + (1 - (w - yMin) / (yMax - yMin)) * ih; }

    box.textContent = "";
    tip.hidden = true;
    var root = svg("svg", {
      viewBox: "0 0 " + W + " " + H, width: W, height: H,
      role: "img", "aria-label": "Line chart of your weight over time"
    });

    // Horizontal grid lines with weight labels
    for (var i = 0; i <= 4; i++) {
      var v = yMin + (yMax - yMin) * i / 4;
      var y = Y(v);
      root.appendChild(svg("line", { x1: m.l, x2: W - m.r, y1: y, y2: y, "class": "c-grid" }));
      var lab = svg("text", { x: m.l - 8, y: y + 4, "text-anchor": "end", "class": "c-label" });
      lab.textContent = r1(v);
      root.appendChild(lab);
    }

    // Date labels along the bottom (up to 5)
    var ticks = Math.min(data.length, 5);
    for (var j = 0; j < ticks; j++) {
      var tt = ticks === 1 ? (minT + maxT) / 2 : minT + (maxT - minT) * j / (ticks - 1);
      var anchor = "middle";
      if (ticks > 1 && j === 0) { anchor = "start"; }
      if (ticks > 1 && j === ticks - 1) { anchor = "end"; }
      var dl = svg("text", { x: X(tt), y: H - 10, "text-anchor": anchor, "class": "c-label" });
      dl.textContent = fmtDate(tt, false);
      root.appendChild(dl);
    }

    // Line and soft area under it
    if (data.length > 1) {
      var path = data.map(function (d, idx) {
        return (idx ? "L" : "M") + X(d.t).toFixed(1) + " " + Y(d.w).toFixed(1);
      }).join(" ");
      root.appendChild(svg("path", {
        d: path + " L" + (W - m.r) + " " + (m.t + ih) + " L" + m.l + " " + (m.t + ih) + " Z",
        "class": "c-area"
      }));
      root.appendChild(svg("path", { d: path, "class": "c-line" }));
    }

    // Points with a tooltip
    function showTip(label, x, y) {
      tip.textContent = label;
      tip.hidden = false;
      tip.style.left = Math.min(Math.max(x, 70), W - 70) + "px";
      tip.style.top = Math.max(y - 40, 0) + "px";
    }
    function hideTip() { tip.hidden = true; }

    data.forEach(function (d, idx) {
      var last = idx === data.length - 1;
      var cx = X(d.t), cy = Y(d.w);
      var label = fmtDate(d.t, true) + ": " + r1(d.w) + " kg";
      var c = svg("circle", {
        cx: cx, cy: cy, r: last ? 6 : 4.5,
        "class": "c-dot" + (last ? " last" : ""), tabindex: 0, "aria-label": label
      });
      c.addEventListener("mouseenter", function () { showTip(label, cx, cy); });
      c.addEventListener("focus", function () { showTip(label, cx, cy); });
      c.addEventListener("click", function () { showTip(label, cx, cy); });
      c.addEventListener("mouseleave", hideTip);
      c.addEventListener("blur", hideTip);
      root.appendChild(c);
    });

    box.appendChild(root);
  }

  var timer = null;
  window.addEventListener("resize", function () {
    clearTimeout(timer);
    timer = setTimeout(draw, 150);
  });
  draw();
})();