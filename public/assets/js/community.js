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

// show the comments after the first five
var moreButtons = document.querySelectorAll('.comment-more');

for (var j = 0; j < moreButtons.length; j++) {
    moreButtons[j].addEventListener('click', function () {
        var extras = this.parentNode.querySelectorAll('.comment-extra');
        var opening = this.getAttribute('data-open') !== 'yes';

        for (var k = 0; k < extras.length; k++) {
            extras[k].hidden = !opening;
        }

        this.setAttribute('data-open', opening ? 'yes' : 'no');
        this.textContent = opening ? 'Show fewer comments' : 'View more comments';
    });
}

// search the posts and show them three at a time
var postSearch = document.getElementById('postSearch');
var postList = document.getElementById('postList');
var postMore = document.getElementById('postMore');
var postEmpty = document.getElementById('postSearchEmpty');
var showAllPosts = false;

function renderPosts() {
    if (!postList) {
        return;
    }

    var term = postSearch ? postSearch.value.toLowerCase() : '';
    var cards = postList.querySelectorAll('.post-card');
    var shown = 0;

    for (var a = 0; a < cards.length; a++) {
        var extra = cards[a].className.indexOf('post-extra') !== -1;
        var match = cards[a].textContent.toLowerCase().indexOf(term) !== -1;
        var visible = match && (showAllPosts || !extra);

        cards[a].hidden = !visible;

        if (visible) {
            shown = shown + 1;
        }
    }

    if (postEmpty) {
        postEmpty.hidden = !(term !== '' && shown === 0);
    }
}

if (postSearch) {
    postSearch.addEventListener('input', renderPosts);
}

if (postMore) {
    postMore.addEventListener('click', function () {
        showAllPosts = !showAllPosts;
        this.textContent = showAllPosts ? 'Show fewer posts' : 'View more posts';
        renderPosts();
    });
}

// i add this part for when u are coming from the "0View on Community" link from Flagged Posts page.. so this part will show and highlight that post or comment in red.. can change colour later if we don want red
function showLinkedItem() {
    var old = document.querySelectorAll('.is-highlighted');

    for (var i = 0; i < old.length; i++) {
        old[i].classList.remove('is-highlighted');
    }

    var target = document.getElementById(location.hash.slice(1));

    if (!target) {
        return;
    }

    var card = target.closest ? target.closest('.post-card') : null;

    if (card && card.className.indexOf('post-extra') !== -1) {
        showAllPosts = true;
        renderPosts();
    }

    if (target.className.indexOf('comment-extra') !== -1) {
        target.hidden = false;
    }

    target.classList.add('is-highlighted');
    target.scrollIntoView({ block: 'center' });
}

window.addEventListener('load', showLinkedItem);
window.addEventListener('hashchange', showLinkedItem);

// big photo popup
var photoModal = document.getElementById('photoModal');

if (photoModal) {
    var photoImage = document.getElementById('photoModalImage');
    var photoText = document.getElementById('photoModalText');
    var photos = document.querySelectorAll('img.post-media');

    for (var b = 0; b < photos.length; b++) {
        photos[b].addEventListener('click', function () {
            photoImage.src = this.getAttribute('data-full');
            photoText.textContent = this.getAttribute('data-caption');
            photoModal.classList.add('open');
        });
    }

    document.getElementById('photoModalClose').addEventListener('click', function () {
        photoModal.classList.remove('open');
    });

    photoModal.addEventListener('click', function (event) {
        if (event.target === photoModal) {
            photoModal.classList.remove('open');
        }
    });
}
