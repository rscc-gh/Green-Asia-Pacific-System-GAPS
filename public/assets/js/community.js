// live character count for the post and comment boxes

function countChars(field, label) {
    function refresh() {
        label.textContent = field.value.length + ' / 255';
    }

    field.addEventListener('input', refresh);
    refresh();
}

var caption = document.getElementById('content');
var captionCount = document.getElementById('captionCount');

if (caption && captionCount) {
    countChars(caption, captionCount);
}

// every comment box on the page gets its own count
var commentFields = document.querySelectorAll('.comment-form input[name="comment"]');

for (var i = 0; i < commentFields.length; i++) {
    var countBox = commentFields[i].parentNode.querySelector('.char-count');

    if (countBox) {
        countChars(commentFields[i], countBox);
    }
}
