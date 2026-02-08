(function () {
  function initIndexSources() {
    var table = document.getElementById('index-sources-table');
    var add = document.getElementById('index-sources-add');
    if (!table || !add) return;
    add.addEventListener('click', function () {
      var body = table.querySelector('tbody');
      if (!body) return;
      var index = body.children.length;
      var row = document.createElement('tr');
      row.innerHTML =
        '<td><input type="text" name="indexSources[' + index + '][table]" /></td>' +
        '<td><input type="text" name="indexSources[' + index + '][fields]" /></td>' +
        '<td><input type="text" name="indexSources[' + index + '][pidField]" value="pid" /></td>' +
        '<td><input type="text" name="indexSources[' + index + '][languageField]" value="sys_language_uid" /></td>' +
        '<td><input type="text" name="indexSources[' + index + '][parentTable]" /></td>' +
        '<td><input type="text" name="indexSources[' + index + '][parentField]" /></td>' +
        '<td><input type="text" name="indexSources[' + index + '][parentTableField]" /></td>';
      body.appendChild(row);
    });
  }

  if (document.readyState === 'loading') {
    document.addEventListener('DOMContentLoaded', initIndexSources);
  } else {
    initIndexSources();
  }
})();
