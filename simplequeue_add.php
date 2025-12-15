<?php
/**
 * Plugin: Simple Queue Add Customer
 * File: simplequeue_add.php
 * Rule: all functions MUST start with simplequeue_add_
 */

register_menu("Add Customer (Simple Queue)", true, "simplequeue_add", 'AFTER_CUSTOMERS', 'ion ion-shuffle');

// ==========================
// MAIN CONTROLLER
// ==========================
function simplequeue_add()
{
    global $ui, $routes, $config;

    _admin();
    $ui->assign('_system_menu', 'simplequeue_add');
    $admin = Admin::_info();
    $ui->assign('_admin', $admin);
    $ui->assign('routes', $routes);
    $ui->assign('_title', 'Add Customer (Simple Queue)');

    // En simple queue normalmente usas planes tipo Hotspot (o crea tu propio type si quieres)
    $pltype = 'Hotspot';
    $plans = ORM::for_table('tbl_plans')->where('type', $pltype)->where('enabled', 1)->find_many();
    $ui->assign('plans', $plans);

    // Ruta: /plugin/simplequeue_add/add
    if ($routes['2'] == 'add') {

        $username    = alphanumeric(_post('username'), ":+_.@-");
        $fullname    = _post('fullname');
        $password    = trim(_post('password'));
        $email       = _post('email');
        $address     = _post('address');
        $phonenumber = _post('phonenumber');
        $city        = _post('city');
        $ppln        = _post('ppln');

        // Simple Queue fields
        $sq_ip   = trim(_post('sq_ip'));
        $sq_rate = trim(_post('sq_rate')); // ejemplo: 20M/20M
        $sq_name = trim(_post('sq_name')); // opcional

        $service_type = 'simplequeue';
        $account_type = 'Personal';

        run_hook('add_customer'); // HOOK
        $msg = '';

        if (Validator::Length($username, 55, 2) == false) {
            $msg .= 'Username should be between 3 to 54 characters<br>';
        }
        if ($ppln == '') {
            $msg .= 'Select Package first!<br>';
        }
        if (Validator::Length($fullname, 36, 1) == false) {
            $msg .= 'Full Name should be between 2 to 25 characters<br>';
        }
        if (!Validator::Length($password, 36, 2)) {
            $msg .= 'Password should be between 3 to 35 characters<br>';
        }

        // Simple Queue validations
        if ($sq_ip == '') {
            $msg .= 'Simple Queue: Client IP is required<br>';
        }
        if ($sq_rate == '') {
            $msg .= 'Simple Queue: Rate limit is required (example 20M/20M)<br>';
        }

        // Username duplicate
        $dchk = ORM::for_table('tbl_customers')->where('username', $username)->find_one();
        if ($dchk) {
            $msg .= Lang::T('Account already exist') . '<br>';
        }

        if ($msg == '') {
            // 1) Create customer
            $d = ORM::for_table('tbl_customers')->create();
            $d->username      = $username;
            $d->password      = $password;
            $d->email         = $email;
            $d->account_type  = $account_type;
            $d->fullname      = $fullname;
            $d->address       = $address;
            $d->created_by    = $admin['id'];
            $d->phonenumber   = Lang::phoneFormat($phonenumber);
            $d->service_type  = $service_type;
            $d->city          = $city;

            // Opcional: guardar IP para referencia (si tu tabla tiene un campo)
            // $d->pppoe_ip = $sq_ip; // NO recomendado si ese campo es solo PPPoE

            $d->save();

            // 2) Recharge
            $plan = ORM::for_table('tbl_plans')->where('enabled', 1)->find_one($ppln);
            $server = $plan['routers'];
            if ($plan['is_radius'] == '1') {
                $server = 'Radius';
            }

            Package::rechargeUser($d['id'], $server, $plan['id'], 'Cash', $admin['fullname']);

            // 3) Create/Update Simple Queue in MikroTik
            if ($server != 'Radius' && !empty($server)) {
                if ($sq_name == '') $sq_name = $d['username'];

                try {
                    $resSq = simplequeue_add_sync_simplequeue($server, $sq_name, $sq_ip, $sq_rate, $d['id']);
                    if (!$resSq['ok']) {
                        _log('SimpleQueueAdd error: ' . $resSq['msg']);
                    }
                } catch (Exception $e) {
                    _log('SimpleQueueAdd exception: ' . $e->getMessage());
                }
            }

            r2(U . 'customers/view/' . $d['id'], 's', Lang::T('Account Created Successfully'));
        } else {
            r2(U . "plugin/simplequeue_add", 'e', $msg);
        }
    }

    $ui->display('simplequeue_add.tpl');
}

// ==========================
// MIKROTIK HELPERS
// ==========================

function simplequeue_add_get_router($router_id) {
    $r = ORM::for_table('tbl_routers')->find_one($router_id);
    if (!$r) return null;

    return [
        'ip'   => $r['ip_address'],
        'user' => $r['username'],
        'pass' => $r['password'],
        'port' => !empty($r['api_port']) ? (int)$r['api_port'] : 8728,
    ];
}

/**
 * IMPORTANTE:
 * Ajusta el require a TU librería RouterOS API real.
 * (Tu PHPNuxBill puede traer RouterosAPI ya incluido en otro lugar.)
 */
function simplequeue_add_mk_connect($router) {
    if (!class_exists('RouterosAPI')) {
        // Ajusta estos paths a tu instalación real si no coincide
        $try1 = __DIR__ . '/../routeros_api.class.php';
        $try2 = __DIR__ . '/routeros_api.class.php';
        if (file_exists($try1)) require_once $try1;
        elseif (file_exists($try2)) require_once $try2;
    }

    if (!class_exists('RouterosAPI')) {
        return ['ok'=>false, 'api'=>null, 'msg'=>'RouterosAPI class not found (missing library)'];
    }

    $API = new RouterosAPI();
    $API->port = (int)$router['port'];

    if (!$API->connect($router['ip'], $router['user'], $router['pass'])) {
        return ['ok'=>false, 'api'=>null, 'msg'=>'Failed to connect to MikroTik API'];
    }

    return ['ok'=>true, 'api'=>$API, 'msg'=>'connected'];
}

function simplequeue_add_mk_simplequeue_find_by_target($API, $target) {
    $API->write('/queue/simple/print', false);
    $API->write('?target=' . $target, true);
    $res = $API->read();
    if (is_array($res) && count($res) > 0) return $res[0];
    return null;
}

function simplequeue_add_mk_simplequeue_add($API, $name, $target, $maxLimit, $comment) {
    $API->write('/queue/simple/add', false);
    $API->write('=name=' . $name, false);
    $API->write('=target=' . $target, false);
    $API->write('=max-limit=' . $maxLimit, false);
    $API->write('=comment=' . $comment, true);
    $res = $API->read();
    if (is_array($res) && isset($res[0]['ret'])) return $res[0]['ret'];
    return true;
}

function simplequeue_add_mk_simplequeue_set($API, $id, $name, $target, $maxLimit, $comment) {
    $API->write('/queue/simple/set', false);
    $API->write('=.id=' . $id, false);
    $API->write('=name=' . $name, false);
    $API->write('=target=' . $target, false);
    $API->write('=max-limit=' . $maxLimit, false);
    $API->write('=comment=' . $comment, true);
    $API->read();
    return true;
}

function simplequeue_add_sync_simplequeue($router_id, $name, $ip, $rate, $customer_id) {
    $router = simplequeue_add_get_router($router_id);
    if (!$router) return ['ok'=>false, 'msg'=>'Router not found in tbl_routers'];

    $conn = simplequeue_add_mk_connect($router);
    if (!$conn['ok']) return ['ok'=>false, 'msg'=>$conn['msg']];
    $API = $conn['api'];

    $target = trim($ip);
    if (strpos($target, '/') === false) $target .= '/32';

    $comment = 'PHPNuxBill SimpleQueue CID=' . $customer_id;

    $found = simplequeue_add_mk_simplequeue_find_by_target($API, $target);

    if ($found && isset($found['.id'])) {
        simplequeue_add_mk_simplequeue_set($API, $found['.id'], $name, $target, $rate, $comment);
        $API->disconnect();
        return ['ok'=>true, 'action'=>'updated', 'id'=>$found['.id']];
    } else {
        $id = simplequeue_add_mk_simplequeue_add($API, $name, $target, $rate, $comment);
        $API->disconnect();
        return ['ok'=>true, 'action'=>'created', 'id'=>$id];
    }
}
