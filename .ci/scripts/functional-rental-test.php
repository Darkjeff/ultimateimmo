<?php
/* Copyright (C) 2026 MDW <mdeweerd@users.noreply.github.com>
 *
 * This program is free software; you can redistribute it and/or modify
 * it under the terms of the GNU General Public License as published by
 * the Free Software Foundation; either version 3 of the License, or
 * (at your option) any later version.
 *
 * This program is distributed in the hope that it will be useful,
 * but WITHOUT ANY WARRANTY; without even the implied warranty of
 * MERCHANTABILITY or FITNESS FOR A PARTICULAR PURPOSE.  See the
 * GNU General Public License for more details.
 *
 * You should have received a copy of the GNU General Public License
 * along with this program. If not, see <https://www.gnu.org/licenses/>.
 */
/**
 * \file    .ci/scripts/functional-rental-test.php
 * \brief   Runs every usual rental management operation of the module at
 *          least once against the CI instance: create an owner, a
 *          property, a building, a renter, a rent (lease), a receipt
 *          (quittance), a payment and a cost, fetch them back, update
 *          the rent, then delete everything through the class API. Every
 *          row carries the UITEST marker and the leftovers of a previous
 *          run are wiped first, so the run is re-iterable. Reads
 *          DOLIBARR_HTDOCS from the environment (see
 *          .github/workflows/test.yml).
 */

if (PHP_SAPI !== 'cli') {
	echo "Error: this script must be run from the command line.\n";
	exit(1);
}

global $conf, $db, $langs, $user, $mysoc;

$htdocs = getenv('DOLIBARR_HTDOCS');
if (!$htdocs || !file_exists($htdocs . '/master.inc.php')) {
	fwrite(STDERR, 'DOLIBARR_HTDOCS does not point at an htdocs directory (got "' . $htdocs . '")' . "\n");
	exit(2);
}

require_once $htdocs . '/master.inc.php';
require_once DOL_DOCUMENT_ROOT . '/user/class/user.class.php';
dol_include_once('/ultimateimmo/class/immoowner.class.php');
dol_include_once('/ultimateimmo/class/immoproperty.class.php');
dol_include_once('/ultimateimmo/class/immobuilding.class.php');
dol_include_once('/ultimateimmo/class/immorenter.class.php');
dol_include_once('/ultimateimmo/class/immorent.class.php');
dol_include_once('/ultimateimmo/class/immoreceipt.class.php');
dol_include_once('/ultimateimmo/class/immopayment.class.php');
dol_include_once('/ultimateimmo/class/immocost.class.php');

// The CI user holds the module rights (see activate-module.php).
$user = new User($db);
if ($user->fetch(1) <= 0) {
	fwrite(STDERR, "Cannot load the CI user (id 1)\n");
	exit(2);
}

$marker = 'UITEST';
$now = dol_now();
$datestart = dol_mktime(12, 0, 0, 1, 1, 2026);
$dateend = dol_mktime(12, 0, 0, 12, 31, 2026);

/**
 * Exit with the message on stderr.
 *
 * @param  string $msg Failure description
 * @return void
 */
function test_fail($msg)
{
	fwrite(STDERR, 'FAIL: ' . $msg . "\n");
	exit(1);
}

/**
 * Print a passed check.
 *
 * @param  string $msg Check description
 * @return void
 */
function test_ok($msg)
{
	echo 'OK: ' . $msg . "\n";
}

/**
 * Assert a condition or fail with the same message.
 *
 * @param  bool   $cond Condition
 * @param  string $msg  Check description
 * @return void
 */
function test_check($cond, $msg)
{
	if ($cond) {
		test_ok($msg);
	} else {
		test_fail($msg);
	}
}

/**
 * Create an object through its class API and return its id, or exit
 * with the object error.
 *
 * @param  CommonObject $object Object with its properties set
 * @param  string      $label   Operation label
 * @return int                  Id of the created object
 */
function test_create($object, $label)
{
	global $user;

	$id = $object->create($user);
	if ($id <= 0) {
		$errors = '';
		if (is_array($object->errors) && !empty($object->errors)) {
			$errors = ' | ' . implode(' | ', $object->errors);
		}
		test_fail('create ' . $label . ': ' . $object->error . $errors);
	}
	test_ok('create ' . $label . ' -> id ' . (int) $id);
	return (int) $id;
}

// Leftovers of a previous run are wiped first, children before parents,
// so a failed run never poisons the next one.
$cleanup = array(
	array('ultimateimmo_immopayment', 'num_payment'),
	array('ultimateimmo_immoreceipt', 'label'),
	array('ultimateimmo_immocost', 'ref'),
	array('ultimateimmo_immorent', 'periode'),
	array('ultimateimmo_building', 'label'),
	array('ultimateimmo_immoproperty', 'label'),
	array('ultimateimmo_immorenter', 'lastname'),
	array('ultimateimmo_immoowner', 'lastname'),
);
$wiped = 0;
foreach ($cleanup as $spec) {
	$resql = $db->query(
		'DELETE FROM ' . MAIN_DB_PREFIX . $spec[0]
		. ' WHERE ' . $spec[1] . " LIKE '" . $db->escape($marker) . "%'"
	);
	if (!$resql) {
		test_fail('cleanup of ' . MAIN_DB_PREFIX . $spec[0] . ': ' . $db->lasterror());
	}
	$wiped += (int) $db->affected_rows($resql);
}
test_ok('cleanup wiped ' . $wiped . ' leftover row(s) of a previous run');

// Prerequisites: the dictionary rows loaded by the module activation.
$resql = $db->query(
	'SELECT rowid FROM ' . MAIN_DB_PREFIX . "c_ultimateimmo_immoproperty_type"
	. ' WHERE active = 1 ORDER BY rowid LIMIT 1'
);
$obj = $resql ? $db->fetch_object($resql) : null;
if (!$obj) {
	test_fail('no active c_ultimateimmo_immoproperty_type row: the module data was not loaded at activation');
}
$propertytype = (int) $obj->rowid;

$resql = $db->query(
	'SELECT id FROM ' . MAIN_DB_PREFIX . "c_paiement WHERE code = 'LIQ' LIMIT 1"
);
$obj = $resql ? $db->fetch_object($resql) : null;
if (!$obj) {
	test_fail('no LIQ payment mode in c_paiement');
}
$paymentmode = (int) $obj->id;

// Operation: create the owner (bailleur).
$owner = new ImmoOwner($db);
$owner->ref = $marker . '-OWNER';
$owner->civility_id = 3;
$owner->firstname = 'Marie';
$owner->lastname = $marker . '-Proprietaire';
$owner->email = strtolower($marker) . '-owner@example.com';
$owner->address = '1 rue du Test';
$owner->zip = '75001';
$owner->town = 'Paris';
$owner->phone = '0102030405';
$owner->status = 1;
$ownerid = test_create($owner, 'ImmoOwner');
$checkowner = new ImmoOwner($db);
test_check($checkowner->fetch($ownerid) > 0 && $checkowner->lastname === $owner->lastname, 'ImmoOwner fetched back');

// Operation: create the property (bien).
$property = new ImmoProperty($db);
$property->label = $marker . '-Bien';
$property->property_type_id = $propertytype;
$property->fk_owner = $ownerid;
$property->address = '1 rue du Test';
$property->zip = '75001';
$property->town = 'Paris';
$property->area = '55';
$property->numroom = 3;
$property->status = 1;
$propertyid = test_create($property, 'ImmoProperty');
$checkproperty = new ImmoProperty($db);
test_check($checkproperty->fetch($propertyid) > 0 && $checkproperty->label === $property->label, 'ImmoProperty fetched back');

// Operation: create the building (immeuble) linked to the property.
$building = new ImmoBuilding($db);
$building->label = $marker . '-Immeuble';
$building->fk_property = $propertyid;
$buildingid = test_create($building, 'ImmoBuilding');
$checkbuilding = new ImmoBuilding($db);
test_check($checkbuilding->fetch($buildingid) > 0 && (int) $checkbuilding->fk_property === $propertyid, 'ImmoBuilding fetched back');

// Operation: create the renter (locataire).
$renter = new ImmoRenter($db);
$renter->ref = $marker . '-RENTER';
$renter->civility_id = 3;
$renter->firstname = 'Lea';
$renter->lastname = $marker . '-Locataire';
$renter->email = strtolower($marker) . '-renter@example.com';
$renter->birth = dol_mktime(12, 0, 0, 1, 1, 1990);
$renter->status = 1;
$renterid = test_create($renter, 'ImmoRenter');
$checkrenter = new ImmoRenter($db);
test_check($checkrenter->fetch($renterid) > 0 && $checkrenter->lastname === $renter->lastname, 'ImmoRenter fetched back');

// Operation: create the rent (contrat de location).
$rent = new ImmoRent($db);
$rent->fk_property = $propertyid;
$rent->fk_owner = $ownerid;
$rent->fk_renter = $renterid;
$rent->location_type_id = 1;
$rent->rentamount = 750;
$rent->chargesamount = 50;
$rent->totalamount = 800;
$rent->deposit = 750;
// periode carries the marker: nomlocataire is only a query alias in the
// class, not a column of llx_ultimateimmo_immorent.
$rent->periode = $marker . '-Periode';
$rent->date_start = $datestart;
$rent->date_end = $dateend;
$rent->date_next_rent = $datestart;
$rent->status = 1;
$rentid = test_create($rent, 'ImmoRent');

// Operation: update the rent (indexation of the amounts).
$rent = new ImmoRent($db);
if ($rent->fetch($rentid) <= 0) {
	test_fail('ImmoRent ' . $rentid . ' not found before update');
}
$rent->rentamount = 800;
$rent->chargesamount = 60;
$rent->totalamount = 860;
if ($rent->update($user) <= 0) {
	test_fail('update ImmoRent: ' . $rent->error);
}
test_ok('update ImmoRent');
$checkrent = new ImmoRent($db);
if ($checkrent->fetch($rentid) <= 0) {
	test_fail('ImmoRent ' . $rentid . ' not found after update');
}
test_check(abs((float) $checkrent->rentamount - 800.0) < 0.00001 && abs((float) $checkrent->chargesamount - 60.0) < 0.00001, 'ImmoRent update persisted');

// Operation: create the receipt (quittance) on the updated amounts.
$receipt = new ImmoReceipt($db);
$receipt->label = $marker . '-Quittance-' . $rentid;
$receipt->fk_rent = $rentid;
$receipt->fk_property = $propertyid;
$receipt->fk_renter = $renterid;
$receipt->fk_owner = $ownerid;
$receipt->rentamount = 800;
$receipt->chargesamount = 60;
$receipt->date_echeance = dol_mktime(12, 0, 0, 2, 1, 2026);
$receipt->date_start = $datestart;
$receipt->date_end = $dateend;
$receipt->paye = 0;
$receipt->status = 0;
$receiptid = test_create($receipt, 'ImmoReceipt');
test_check(abs((float) $receipt->total_amount - 860.0) < 0.00001, 'ImmoReceipt total_amount = rent + charges');
$checkreceipt = new ImmoReceipt($db);
test_check($checkreceipt->fetch($receiptid) > 0 && $checkreceipt->label === $receipt->label, 'ImmoReceipt fetched back');

// Operation: record the payment of the receipt (règlement).
$payment = new ImmoPayment($db);
$payment->fk_receipt = $receiptid;
$payment->fk_rent = $rentid;
$payment->fk_property = $propertyid;
$payment->fk_renter = $renterid;
$payment->fk_owner = $ownerid;
$payment->amount = 860;
$payment->amounts = array(860);
$payment->date_payment = $now;
$payment->fk_mode_reglement = $paymentmode;
$payment->num_payment = $marker . '-001';
$payment->note_public = $marker . ' monthly payment';
$paymentid = test_create($payment, 'ImmoPayment');
test_check(preg_match('/^\(PROV\d+\)$/', (string) $payment->ref) === 1, 'ImmoPayment ref follows the (PROVid) pattern');
$checkpayment = new ImmoPayment($db);
if ($checkpayment->fetch($paymentid) <= 0) {
	test_fail('ImmoPayment ' . $paymentid . ' not found after create');
}
test_check(abs((float) $checkpayment->amount - 860.0) < 0.00001 && (int) $checkpayment->fk_receipt === $receiptid, 'ImmoPayment fetched back');

// Operation: record a cost (charge) on the property.
$cost = new ImmoCost($db);
$cost->ref = $marker . '-CHARGE';
$cost->label = $marker . '-Charge-associee';
$cost->fk_property = $propertyid;
$cost->fk_owner = $ownerid;
$cost->amount = 120;
$cost->date_start = $datestart;
$cost->date_end = $dateend;
$cost->status = 1;
$costid = test_create($cost, 'ImmoCost');
$checkcost = new ImmoCost($db);
test_check($checkcost->fetch($costid) > 0 && $checkcost->label === $cost->label, 'ImmoCost fetched back');

// Operation: delete everything through the class API, children first.
$deletions = array(
	array('ImmoPayment', $paymentid),
	array('ImmoReceipt', $receiptid),
	array('ImmoCost', $costid),
	array('ImmoRent', $rentid),
	array('ImmoBuilding', $buildingid),
	array('ImmoProperty', $propertyid),
	array('ImmoRenter', $renterid),
	array('ImmoOwner', $ownerid),
);
foreach ($deletions as $spec) {
	$classname = $spec[0];
	$object = new $classname($db);
	if ($object->fetch($spec[1]) <= 0) {
		test_fail('delete ' . $classname . ' ' . $spec[1] . ': not found before delete');
	}
	if ($object->delete($user) <= 0) {
		$errors = '';
		if (is_array($object->errors) && !empty($object->errors)) {
			$errors = ' | ' . implode(' | ', $object->errors);
		}
		test_fail('delete ' . $classname . ' ' . $spec[1] . ': ' . $object->error . $errors);
	}
	$resql = $db->query(
		'SELECT COUNT(*) AS nb FROM ' . MAIN_DB_PREFIX . $object->table_element
		. ' WHERE rowid = ' . (int) $spec[1]
	);
	$obj = $resql ? $db->fetch_object($resql) : null;
	test_check($obj !== null && (int) $obj->nb === 0, 'delete ' . $classname . ' ' . $spec[1] . ' (row gone)');
}

echo "Functional rental test: all usual rental management operations passed\n";
