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

// true when every typed word starts a word in the post text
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

// the author, role and caption only, not the date, comments or buttons
function postText(card) {
    var bits = [];
    var author = card.querySelector('.post-author');
    var meta = card.querySelector('.post-meta');
    var caption = card.querySelector('.post-text');

    if (author) {
        bits.push(author.textContent);
    }

    // the meta line is role and date, keep the role part only
    if (meta) {
        bits.push(meta.textContent.split('\u00b7')[0]);
    }

    if (caption) {
        bits.push(caption.textContent);
    }

    return bits.join(' ');
}

function renderPosts() {
    if (!postList) {
        return;
    }

    var term = postSearch ? postSearch.value.toLowerCase().trim() : '';
    var cards = postList.querySelectorAll('.post-card');
    var shown = 0;

    for (var a = 0; a < cards.length; a++) {
        var extra = cards[a].className.indexOf('post-extra') !== -1;
        var match = term === '' || startsAnyWord(postText(cards[a]), term);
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

// three dot menu on posts
var postMenus = document.querySelectorAll('.post-menu');

for (var n = 0; n < postMenus.length; n++) {
    postMenus[n].querySelector('.post-menu-toggle').addEventListener('click', function () {
        var menu = this.parentNode;
        var isOpen = menu.classList.contains('open');

        for (var x = 0; x < postMenus.length; x++) {
            postMenus[x].classList.remove('open');
            postMenus[x].querySelector('.post-menu-toggle').setAttribute('aria-expanded', 'false');
        }

        if (!isOpen) {
            menu.classList.add('open');
            this.setAttribute('aria-expanded', 'true');
        }
    });
}

document.addEventListener('click', function (event) {
    for (var x = 0; x < postMenus.length; x++) {
        if (!postMenus[x].contains(event.target)) {
            postMenus[x].classList.remove('open');
            postMenus[x].querySelector('.post-menu-toggle').setAttribute('aria-expanded', 'false');
        }
    }
});

// custom popup for flag and remove
var confirmModal = document.getElementById('confirmModal');

if (confirmModal) {
    var confirmButtons = document.querySelectorAll('.post-btn, .post-menu-item');
    var confirmTitle = document.getElementById('confirmTitle');
    var confirmText = document.getElementById('confirmText');
    var confirmAction = document.getElementById('confirmAction');
    var confirmPostId = document.getElementById('confirmPostId');
    var confirmCommentId = document.getElementById('confirmCommentId');
    var confirmSubmit = document.getElementById('confirmSubmit');
    var confirmCancel = document.getElementById('confirmCancel');

    for (var c = 0; c < confirmButtons.length; c++) {
        confirmButtons[c].addEventListener('click', function () {
            var action = this.getAttribute('data-action');

            confirmAction.value = action;
            confirmPostId.value = this.getAttribute('data-post') || '0';

            if (confirmCommentId) {
                confirmCommentId.value = this.getAttribute('data-comment') || '0';
            }

            confirmTitle.textContent = this.getAttribute('data-title');
            confirmText.textContent = this.getAttribute('data-text');
            confirmSubmit.textContent = this.getAttribute('data-submit');

            if (action === 'remove') {
                confirmSubmit.classList.add('is-remove');
            } else {
                confirmSubmit.classList.remove('is-remove');
            }

            for (var x = 0; x < postMenus.length; x++) {
                postMenus[x].classList.remove('open');
                postMenus[x].querySelector('.post-menu-toggle').setAttribute('aria-expanded', 'false');
            }

            confirmModal.classList.add('open');
            confirmSubmit.focus();
        });
    }

    confirmCancel.addEventListener('click', function () {
        confirmModal.classList.remove('open');
    });

    confirmModal.addEventListener('click', function (event) {
        if (event.target === confirmModal) {
            confirmModal.classList.remove('open');
        }
    });

    document.addEventListener('keydown', function (event) {
        if (event.key === 'Escape') {
            confirmModal.classList.remove('open');
        }
    });
}
