// filter the dashboard tables as you type

var filterBox = document.getElementById('rowFilter');
var emptyNote = document.getElementById('rowFilterEmpty');

if (filterBox) {
    filterBox.addEventListener('input', function () {
        var text = filterBox.value.toLowerCase();
        var rows = document.querySelectorAll('.dash-table tbody tr');
        var shown = 0;

        for (var i = 0; i < rows.length; i++) {
            var found = rows[i].innerText.toLowerCase().indexOf(text) !== -1;

            rows[i].hidden = !found;

            if (found) {
                shown = shown + 1;
            }
        }

        // no point hiding every row without saying why
        if (emptyNote) {
            emptyNote.hidden = !(text !== '' && shown === 0);
        }
    });
}
