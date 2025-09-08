<?php

Schedule::call(function () {
    DB::table('user_otps')->where('created_at', '<', now()->subMinutes(5))->delete();
})->daily();
