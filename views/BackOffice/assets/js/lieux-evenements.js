/* Module 4 : recherche et tri des tableaux (remplace DataTables, sans dépendance) */
document.addEventListener("DOMContentLoaded", function () {
  document.querySelectorAll("table.table-sortable").forEach(function (table) {
    var tbody = table.tBodies[0];
    if (!tbody) { return; }

    // Champ de recherche au-dessus du tableau
    var champ = document.createElement("input");
    champ.type = "search";
    champ.className = "form-control form-control-sm mb-2";
    champ.style.maxWidth = "280px";
    champ.placeholder = "Rechercher dans le tableau...";
    champ.setAttribute("aria-label", "Rechercher dans le tableau");
    table.parentNode.insertBefore(champ, table);
    champ.addEventListener("input", function () {
      var q = champ.value.trim().toLowerCase();
      Array.prototype.forEach.call(tbody.rows, function (tr) {
        tr.hidden = q !== "" && tr.textContent.toLowerCase().indexOf(q) === -1;
      });
    });

    // Tri par clic sur l'en-tête
    var ths = table.tHead ? table.tHead.rows[0].cells : [];
    Array.prototype.forEach.call(ths, function (th, index) {
      if (th.classList.contains("no-sort") || /action/i.test(th.textContent)) { return; }
      th.addEventListener("click", function () {
        var asc = !th.classList.contains("tri-asc");
        Array.prototype.forEach.call(ths, function (o) { o.classList.remove("tri-asc", "tri-desc"); });
        th.classList.add(asc ? "tri-asc" : "tri-desc");
        var rows = Array.prototype.slice.call(tbody.rows);
        rows.sort(function (a, b) {
          var x = a.cells[index].textContent.trim(), y = b.cells[index].textContent.trim();
          var nx = parseFloat(x.replace(",", ".")), ny = parseFloat(y.replace(",", "."));
          var r = (!isNaN(nx) && !isNaN(ny) && /^[0-9.,\s]+/.test(x)) ? nx - ny : x.localeCompare(y, "fr", { numeric: true });
          return asc ? r : -r;
        });
        rows.forEach(function (tr) { tbody.appendChild(tr); });
      });
    });
  });
});
