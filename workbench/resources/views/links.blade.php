<!DOCTYPE html>
<html lang="{{ str_replace('_', '-', app()->getLocale()) }}">
    <head>
        <style>
            .hidden { display: none; }
            .spacer { height: 3000px; }
        </style>
    </head>
    <body>
        <a href="#hidden-profile" class="hidden">Profile</a>
        <a href="#profile">Profile</a>

        <div class="hidden">
            <a href="#only-hidden">Only Hidden</a>
        </div>

        <a href="#apostrophe">Taylor's Page</a>
        <a href="#quotes">Say "hi" \ back</a>

        <nav dusk="nav">
            <a href="#settings">Settings</a>
        </nav>

        <a href="#outside">Outside</a>

        <div class="spacer"></div>

        <div dusk="bottom">Bottom</div>
    </body>
</html>
