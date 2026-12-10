// search the tables by name and switch the status of the activity list

var filterBox = document.getElementById('rowFilter');
var emptyNote = document.getElementById('rowFilterEmpty');
var statusButtons = document.querySelectorAll('.dash-status-btn');
var statusPick = '';

// true when a word in the name starts with the typed text
function startsAnyWord(text, term) {
    var typed = term.split(' ');
    var words = text.toLowerCase().split(/[^a-z0-9]+/);

    for (var a = 0; a < typed.length; a++) {
        var one = typed[a];
        var hit = false;

        if (one === '') {
            continue;
        }

        for (var b = 0; b < words.length; b++) {
            if (words[b].indexOf(one) === 0) {
                hit = true;
                break;
            }
        }

        if (!hit) {
            return false;
        }
    }

    return true;
}

// the name sits in the first cell of every row
function rowName(row) {
    var cell = row.querySelector('td');

    if (!cell) {
        return '';
    }

    return cell.innerText;
}

function applyFilters() {
    var text = filterBox ? filterBox.value.toLowerCase().trim() : '';
    var rows = document.querySelectorAll('.dash-table tbody tr');
    var shown = 0;

    for (var i = 0; i < rows.length; i++) {
        var nameOk = text === '' || startsAnyWord(rowName(rows[i]), text);
        var statusOk = true;
        var rowStatus = rows[i].getAttribute('data-status');

        // only the activity list carries a status
        if (statusPick !== '' && rowStatus) {
            statusOk = rowStatus === statusPick;
        }

        rows[i].hidden = !(nameOk && statusOk);

        if (!rows[i].hidden) {
            shown = shown + 1;
        }
    }

    // no point hiding every row without saying why
    if (emptyNote) {
        emptyNote.hidden = !((text !== '' || statusPick !== '') && shown === 0 && rows.length > 0);
    }
}

if (filterBox) {
    filterBox.addEventListener('input', applyFilters);
}

for (var s = 0; s < statusButtons.length; s++) {
    statusButtons[s].addEventListener('click', function () {
        for (var t = 0; t < statusButtons.length; t++) {
            statusButtons[t].classList.remove('is-current');
        }

        this.classList.add('is-current');
        statusPick = this.getAttribute('data-status');
        applyFilters();
    });
}

// no status is picked on load, so every row shows
applyFilters();
