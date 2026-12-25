<?php

    require_once __DIR__ . '/../app/config/session.php';

    $page = $_GET['page'] ?? 'home';

    switch ($page) {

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

        case 'dashboard':
            require __DIR__ . '/../app/views/user/dashboard.php';
            break;

        case 'myprofile':
            require __DIR__ . '/../app/views/user/myprofile.php';
            break;
            
        case 'activities':
            require __DIR__ . '/../app/views/user/activities.php';
            break;

        case 'activity':
            require __DIR__ . '/../app/actions/activity.php';
            break;

        case 'pendingactivities':
            require __DIR__ . '/../app/views/user/pendingactivities.php';
            break;

        case 'pendingactivity':
            require __DIR__ . '/../app/actions/pendingactivity.php';
            break;

        case 'pendingposts':
            require __DIR__ . '/../app/views/user/pendingposts.php';
            break;

        case 'pendingpost':
            require __DIR__ . '/../app/actions/pendingpost.php';
            break;

        case 'pendingrewards':
            require __DIR__ . '/../app/views/user/pendingrewards.php';
            break;

        case 'pendingreward':
            require __DIR__ . '/../app/actions/pendingreward.php';
            break;

        case 'activitycompletion':
            require __DIR__ . '/../app/views/user/activitycompletion.php';
            break;

        case 'activitycompletionaction':
            require __DIR__ . '/../app/actions/activitycompletionaction.php';
            break;
        
        case 'rewards':
            require __DIR__ . '/../app/views/user/rewards.php';
            break;
        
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

        case 'allstatistics':
            require __DIR__ . '/../app/views/user/allstatistics.php';
            break;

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

        case 'myactivitiescreated':
            require __DIR__ . '/../app/views/user/myactivitiescreated.php';
            break;

        case 'myrewardscreated':
            require __DIR__ . '/../app/views/user/myrewardscreated.php';
            break;

        // Action route: receives the create form from My Rewards Created.
        case 'createreward':
            require __DIR__ . '/../app/actions/createreward.php';
            break;

        // Moderation queue: posts with status = 'Flagged'.
        case 'flaggedposts':
            require __DIR__ . '/../app/views/user/flaggedposts.php';
            break;
        
            case 'flaggedpost':
            require __DIR__ . '/../app/actions/flaggedpost.php';
            break;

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

        case 'mystatistics':
            require __DIR__ . '/../app/views/user/mystatistics.php';
            break;

        case 'verifyreward':
            require __DIR__ . '/../app/views/user/verifyreward.php';
            break;

        case 'redeem':
            require __DIR__ . '/../app/actions/redeem.php';
            break;

        case 'loginprocess':
            require __DIR__ . '/../app/actions/login.php';
            break;

        case 'signupprocess':
            require __DIR__ . '/../app/actions/signup.php';
            break;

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

        case 'readnotification':
            require __DIR__ . '/../app/actions/readnotification.php';
            break;

        case 'myrewardsredeemed':
            require __DIR__ . '/../app/views/user/myrewardsredeemed.php';
            break;

        case 'mypoints':
            require __DIR__ . '/../app/views/user/mypoints.php';
            break;

        case 'myactivitiesjoined':
            require __DIR__ . '/../app/views/user/myactivitiesjoined.php';
            break;

        case 'leaderboard':
            require __DIR__ . '/../app/views/user/leaderboard.php';
            break;

        case 'logout':
            require __DIR__ . '/../app/actions/logout.php';
            break;

        default:
            http_response_code(404);
            require __DIR__ . '/../app/views/errors/404.php';
            break;
    }
    
?>
