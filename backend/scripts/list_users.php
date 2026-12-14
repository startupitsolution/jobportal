<?php
App\Models\User::select('email','user_type')->orderBy('user_type')->get()->each(function($u){ echo $u->user_type.' | '.$u->email.PHP_EOL; });
