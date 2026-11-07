/* FitGuide - app.js */
(function () {
  "use strict";

  /* ---------- Mobile sidebar ---------- */
  var sidebar = document.getElementById("sidebar");
  var backdrop = document.getElementById("backdrop");
  var menuBtn = document.getElementById("menuBtn");

  function setSidebar(open) {
    sidebar.classList.toggle("open", open);
    backdrop.classList.toggle("show", open);
  }
  if (sidebar && menuBtn && backdrop) {
    menuBtn.addEventListener("click", function () {
      setSidebar(!sidebar.classList.contains("open"));
    });
    backdrop.addEventListener("click", function () { setSidebar(false); });
  }

  /* ---------- Show / hide password ---------- */
  document.querySelectorAll(".toggle-pass").forEach(function (btn) {
    btn.addEventListener("click", function () {
      var input = document.getElementById(btn.getAttribute("data-target"));
      if (input) { input.type = input.type === "password" ? "text" : "password"; }
    });
  });

  /* ---------- Password strength meter ---------- */
  var pw = document.getElementById("password");
  var bar = document.getElementById("strengthBar");
  var txt = document.getElementById("strengthText");
  if (pw && bar && txt) {
    pw.addEventListener("input", function () {
      var v = pw.value, score = 0;
      if (v.length >= 8) { score++; }
      if (v.length >= 12) { score++; }
      if (/[a-z]/.test(v) && /[A-Z]/.test(v)) { score++; }
      if (/\d/.test(v)) { score++; }
      if (/[^A-Za-z0-9]/.test(v)) { score++; }
      var levels = [
        ["Too weak", "#d64545", 15], ["Weak", "#e8685a", 30], ["Fair", "#f59e0b", 55],
        ["Good", "#7cc576", 80], ["Strong", "#1f9d63", 100]
      ];
      var lv = levels[Math.min(Math.max(score - 1, 0), 4)];
      bar.style.width = v ? lv[2] + "%" : "0";
      bar.style.background = lv[1];
      txt.textContent = v ? lv[0] : "";
    });
  }

  /* ---------- Form validation helpers ---------- */
  // Returns an error message, or "" when the field is fine.
  function check(name, form) {
    var el = form.elements[name];
    if (!el) { return ""; }
    var raw = el.value || "";
    var v = raw.trim();
    var n = Number(v);
    switch (name) {
      case "username":
        return /^[A-Za-z0-9_]{3,30}$/.test(v) ? "" : "Use 3-30 letters, numbers or underscores.";
      case "email":
        return /^[^@\s]+@[^@\s]+\.[^@\s]+$/.test(v) ? "" : "Enter a valid email address.";
      case "password":
        return raw.length >= 8 && raw.length <= 72 ? "" : "Password must be 8-72 characters.";
      case "confirm":
        return raw === form.elements.password.value ? "" : "Passwords do not match.";
      case "full_name":
        return v !== "" ? "" : "Enter your full name.";
      case "age":
        return /^\d+$/.test(v) && n >= 10 && n <= 100 ? "" : "Age must be between 10 and 100.";
      case "height_cm":
        return v !== "" && n >= 100 && n <= 250 ? "" : "Height must be between 100 and 250 cm.";
      case "weight_kg":
        return v !== "" && n >= 30 && n <= 300 ? "" : "Weight must be between 30 and 300 kg.";
      default:
        return v !== "" ? "" : "Please choose one.";
    }
  }

  // Shows (or clears) the error text under a field
  function setError(wrap, msg) {
    wrap.querySelectorAll(".field-error").forEach(function (p) { p.remove(); });
    wrap.classList.toggle("has-error", !!msg);
    if (msg) {
      var p = document.createElement("p");
      p.className = "field-error";
      p.textContent = msg;
      wrap.appendChild(p);
    }
  }

  /* ---------- Signup form: two steps ---------- */
  var form = document.getElementById("signupForm");
  if (form) {
    var steps = Array.prototype.slice.call(form.querySelectorAll(".step"));
    var marks = form.querySelectorAll(".stepper .s");
    var current = parseInt(form.getAttribute("data-start") || "1", 10) - 1;

    var show = function (i) {
      current = i;
      steps.forEach(function (s, idx) { s.classList.toggle("active", idx === i); });
      marks.forEach(function (m, idx) {
        m.classList.toggle("active", idx === i);
        m.classList.toggle("done", idx < i);
      });
    };

    // Validates every field in step i. Returns the first bad field wrapper, or null.
    var validateStep = function (i) {
      var firstBad = null;
      steps[i].querySelectorAll(".field[data-field]").forEach(function (wrap) {
        var msg = check(wrap.getAttribute("data-field"), form);
        setError(wrap, msg);
        if (msg && !firstBad) { firstBad = wrap; }
      });
      return firstBad;
    };

    var focusField = function (wrap) {
      var c = wrap.querySelector("input, select");
      if (c) { c.focus(); }
    };

    var next = function () {
      var bad = validateStep(current);
      if (bad) { focusField(bad); return; }
      show(current + 1);
    };

    show(current);

    form.querySelectorAll("[data-next]").forEach(function (b) { b.addEventListener("click", next); });
    form.querySelectorAll("[data-prev]").forEach(function (b) {
      b.addEventListener("click", function () { show(current - 1); });
    });

    // Enter on the first step means "Continue", not "submit"
    form.addEventListener("keydown", function (e) {
      if (e.key === "Enter" && current < steps.length - 1 && e.target.tagName !== "BUTTON") {
        e.preventDefault();
        next();
      }
    });

    // Re-check a field as the user fixes it
    form.addEventListener("input", function (e) {
      var wrap = e.target.closest(".field[data-field]");
      if (wrap && wrap.classList.contains("has-error")) {
        setError(wrap, check(wrap.getAttribute("data-field"), form));
      }
      if ((e.target.name === "password" || e.target.name === "confirm") && form.elements.confirm.value !== "") {
        var cw = form.querySelector('.field[data-field="confirm"]');
        if (cw) { setError(cw, check("confirm", form)); }
      }
    });

    // Final check of both steps before sending
    form.addEventListener("submit", function (e) {
      for (var i = 0; i < steps.length; i++) {
        var bad = validateStep(i);
        if (bad) { e.preventDefault(); show(i); focusField(bad); return; }
      }
    });
  }
})();