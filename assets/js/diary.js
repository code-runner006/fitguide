/* FitGuide - diary.js: food filter, live preview and delete confirmation */
(function () {
  "use strict";

  /* ---------- Ask before deleting an entry ---------- */
  document.querySelectorAll("form[data-delete]").forEach(function (f) {
    f.addEventListener("submit", function (e) {
      if (!window.confirm("Remove this entry from your diary?")) { e.preventDefault(); }
    });
  });

  var select = document.getElementById("food_id");
  var search = document.getElementById("foodSearch");
  var servings = document.getElementById("servings");
  var preview = document.getElementById("preview");
  if (!select || !search || !servings || !preview) { return; }

  /* ---------- Remember every food so the list can be filtered and rebuilt ---------- */
  var all = [];
  Array.prototype.forEach.call(select.querySelectorAll("option"), function (o) {
    if (o.value !== "") {
      all.push({ el: o, cat: o.getAttribute("data-cat"), text: o.textContent.trim().toLowerCase() });
    }
  });

  function rebuild() {
    var term = search.value.trim().toLowerCase();
    var keep = select.value;

    select.textContent = "";
    var first = document.createElement("option");
    first.value = "";
    select.appendChild(first);

    var group = null, lastCat = "", matches = 0, lastMatch = null, keptStillListed = false;
    all.forEach(function (item) {
      if (term && item.text.indexOf(term) === -1) { return; }
      if (item.cat !== lastCat) {
        group = document.createElement("optgroup");
        group.label = item.cat;
        select.appendChild(group);
        lastCat = item.cat;
      }
      group.appendChild(item.el);
      matches++;
      lastMatch = item.el;
      if (item.el.value === keep) { keptStillListed = true; }
    });

    first.textContent = matches ? "Choose a food..." : "No foods match your search";

    if (keptStillListed) {
      select.value = keep;                       // keep the user's choice
    } else if (matches === 1) {
      select.value = lastMatch.value;            // only one result: pick it
    } else {
      select.value = "";
    }
    showPreview();
  }

  /* ---------- Show the calories and macros for the chosen amount ---------- */
  function r1(n) { return String(Math.round(n * 10) / 10); }

  function showPreview() {
    var opt = select.options[select.selectedIndex];
    var s = parseFloat(servings.value);

    if (!opt || opt.value === "") {
      preview.textContent = "Choose a food to see its calories.";
      return;
    }
    if (!(s > 0)) {
      preview.textContent = "Enter the number of servings.";
      return;
    }
    preview.textContent =
      r1(s) + " x " + opt.getAttribute("data-serving") + " = " +
      Math.round(parseFloat(opt.getAttribute("data-kcal")) * s) + " kcal  |  Protein " +
      r1(parseFloat(opt.getAttribute("data-p")) * s) + " g  |  Carbs " +
      r1(parseFloat(opt.getAttribute("data-c")) * s) + " g  |  Fat " +
      r1(parseFloat(opt.getAttribute("data-f")) * s) + " g";
  }

  search.addEventListener("input", rebuild);
  select.addEventListener("change", showPreview);
  servings.addEventListener("input", showPreview);

  // Do not submit the form when Enter is pressed inside the search box
  search.addEventListener("keydown", function (e) {
    if (e.key === "Enter") { e.preventDefault(); }
  });

  showPreview();
})();