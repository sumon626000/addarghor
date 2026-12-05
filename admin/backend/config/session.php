<?php
return ['driver'=>'file','lifetime'=>30,'expire_on_close'=>true,'encrypt'=>true,'files'=>storage_path('framework/sessions'),'cookie'=>'adda_admin_session','path'=>'/','domain'=>null,'secure'=>true,'http_only'=>true,'same_site'=>'lax','lottery'=>[2,100]];
