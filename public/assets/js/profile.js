// small helpers for the edit form on this page

var editForm = document.querySelector('.profile-form');
var formNote = document.getElementById('profileFormNote');
var nameField = document.getElementById('full_name');
var emailField = document.getElementById('email');
var phoneField = document.getElementById('mob_num');

function showNote(text) {
    if (!formNote) {
        return;
    }

    formNote.textContent = text;
    formNote.hidden = text === '';
}

// the phone box takes digits only, letters are dropped as you type
if (phoneField) {
    phoneField.addEventListener('input', function () {
        var clean = this.value.replace(/[^0-9]/g, '');

        if (clean !== this.value) {
            this.value = clean;
            showNote('The phone number takes digits only.');
        }
    });
}

// last check before the form leaves the page
if (editForm) {

    editForm.addEventListener('submit', function (event) {
        var name = nameField.value.trim();
        var email = emailField.value.trim();
        var at = email.indexOf('@');

        if (name.length < 1 || name.length > 64) {
            showNote('Your name needs to be between 1 and 64 characters.');
            event.preventDefault();
            return;
        }

        // one @ and a dot after it is enough for a quick check
        if (at < 1 || email.indexOf('.', at) < 0 || email.length > 32) {
            showNote('That email does not look right.');
            event.preventDefault();
            return;
        }

        showNote('');
    });

    // the note goes away once the fields are edited again
    nameField.addEventListener('input', function () {
        showNote('');
    });

    emailField.addEventListener('input', function () {
        showNote('');
    });
}
