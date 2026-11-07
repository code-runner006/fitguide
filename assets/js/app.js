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
})();