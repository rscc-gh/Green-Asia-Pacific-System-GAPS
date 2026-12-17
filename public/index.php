<?php
// this is the front controller. every link on the site looks like
// /RWDD2507/public/?page=something and this file loads the right page or action.
// an unknown page name goes to the 404 page.

require_once __DIR__ . '/../app/config/session.php';

// the page name from the url. no page name means the home page
$page = $_GET['page'] ?? 'home';

switch ($page) {

    // ---- visitor pages ----
    case 'home':
        require __DIR__ . '/../app/views/visitor/home.php';
        break;

    case 'about':
        require __DIR__ . '/../app/views/visitor/about.php';
        break;

    case 'contact':
        require __DIR__ . '/../app/views/visitor/contact.php';
        break;

    case 'signup':
        require __DIR__ . '/../app/views/visitor/signup.php';
        break;

    case 'login':
        require __DIR__ . '/../app/views/visitor/login.php';
        break;

    // ---- shared logged in pages ----
    case 'dashboard':
        require __DIR__ . '/../app/views/user/dashboard.php';
        break;

    case 'myprofile':
        require __DIR__ . '/../app/views/user/myprofile.php';
        break;

    // ---- activities ----
    case 'activities':
        require __DIR__ . '/../app/views/user/activities.php';
        break;

    // action: join or leave an activity from the activities page
    case 'activity':
        require __DIR__ . '/../app/actions/activity.php';
        break;

    // ---- moderator review pages ----
    case 'pendingactivities':
        require __DIR__ . '/../app/views/user/pendingactivities.php';
        break;

    // action: approve or reject a pending activity
    case 'pendingactivity':
        require __DIR__ . '/../app/actions/pendingactivity.php';
        break;

    case 'pendingposts':
        require __DIR__ . '/../app/views/user/pendingposts.php';
        break;

    // action: approve or reject a pending post
    case 'pendingpost':
        require __DIR__ . '/../app/actions/pendingpost.php';
        break;

    case 'pendingrewards':
        require __DIR__ . '/../app/views/user/pendingrewards.php';
        break;

    // action: approve or reject a pending reward
    case 'pendingreward':
        require __DIR__ . '/../app/actions/pendingreward.php';
        break;

    case 'activitycompletion':
        require __DIR__ . '/../app/views/user/activitycompletion.php';
        break;

    // action: approve or reject a finished activity
    case 'activitycompletionaction':
        require __DIR__ . '/../app/actions/activitycompletionaction.php';
        break;

    // ---- rewards ----
    case 'rewards':
        require __DIR__ . '/../app/views/user/rewards.php';
        break;

    // ---- admin: manage accounts ----
    case 'manageaccounts':
        require __DIR__ . '/../app/views/user/manageaccounts.php';
        break;

    // Confirmation page opened by the Delete button on Manage Accounts.
    case 'deleteaccount':
        require __DIR__ . '/../app/views/user/deleteaccount.php';
        break;

    // Action route: receives the create / edit / delete forms from Manage Accounts.
    case 'manageaccount':
        require __DIR__ . '/../app/actions/manageaccount.php';
        break;

    // ---- admin: statistics ----
    case 'allstatistics':
        require __DIR__ . '/../app/views/user/allstatistics.php';
        break;

    // ---- admin: announcements ----
    case 'createnotifications':
        require __DIR__ . '/../app/views/user/createnotifications.php';
        break;

    // Action route: receives the send / delete forms from Create Announcements.
    case 'createnotification':
        require __DIR__ . '/../app/actions/createnotification.php';
        break;

    // Confirmation page opened by the Delete button on Create Announcements.
    case 'deletenotification':
        require __DIR__ . '/../app/views/user/deletenotification.php';
        break;

    // ---- admin and business: what I created ----
    case 'myactivitiescreated':
        require __DIR__ . '/../app/views/user/myactivitiescreated.php';
        break;

    case 'myrewardscreated':
        require __DIR__ . '/../app/views/user/myrewardscreated.php';
        break;

    // ---- flagged posts and comments (admin and moderator) ----
    case 'flaggedposts':
        require __DIR__ . '/../app/views/user/flaggedposts.php';
        break;

    // action: keep or remove a flagged item
    case 'flaggedpost':
        require __DIR__ . '/../app/actions/flaggedpost.php';
        break;

    // ---- community ----
    case 'community':
        require __DIR__ . '/../app/views/user/community.php';
        break;

    // My Posts (member / business partner), and the profile of another user.
    case 'myposts':
        require __DIR__ . '/../app/views/user/myposts.php';
        break;

    case 'profile':
        require __DIR__ . '/../app/views/user/profile.php';
        break;

    case 'createpost':
        require __DIR__ . '/../app/views/user/createpost.php';
        break;

    // ---- business pages ----
    case 'mystatistics':
        require __DIR__ . '/../app/views/user/mystatistics.php';
        break;

    case 'verifyreward':
        require __DIR__ . '/../app/views/user/verifyreward.php';
        break;

    // action: redeem a reward
    case 'redeem':
        require __DIR__ . '/../app/actions/redeem.php';
        break;

    // ---- login and signup actions ----
    case 'loginprocess':
        require __DIR__ . '/../app/actions/login.php';
        break;

    case 'signupprocess':
        require __DIR__ . '/../app/actions/signup.php';
        break;

    // ---- badges, notifications and goals ----
    case 'badges':
        require __DIR__ . '/../app/views/user/badges.php';
        break;

    case 'mybadges':
        require __DIR__ . '/../app/views/user/mybadges.php';
        break;

    case 'notifications':
        require __DIR__ . '/../app/views/user/notifications.php';
        break;

    case 'goals':
        require __DIR__ . '/../app/views/user/goals.php';
        break;

    // action: mark one notification as read
    case 'readnotification':
        require __DIR__ . '/../app/actions/readnotification.php';
        break;

    // ---- member pages ----
    case 'myrewardsredeemed':
        require __DIR__ . '/../app/views/user/myrewardsredeemed.php';
        break;

    case 'mypoints':
        require __DIR__ . '/../app/views/user/mypoints.php';
        break;

    case 'myactivitiesjoined':
        require __DIR__ . '/../app/views/user/myactivitiesjoined.php';
        break;

    // action: log out and go back to the home page
    case 'logout':
        require __DIR__ . '/../app/actions/logout.php';
        break;

    // unknown page name
    default:
        http_response_code(404);
        require __DIR__ . '/../app/views/errors/404.php';
        break;
}
?>
