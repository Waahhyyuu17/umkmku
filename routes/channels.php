<?php

use Illuminate\Support\Facades\Broadcast;

/*
| Channel "orders" bersifat publik (tanpa auth) supaya layar dapur & papan
| antrean gampang dibuka. Karena ini channel PUBLIK, JANGAN siarkan data
| sensitif. Untuk membatasi akses, ubah menjadi PrivateChannel di event
| dan daftarkan otorisasinya di sini.
*/
