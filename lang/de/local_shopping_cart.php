<?php
// This file is part of Moodle - https://moodle.org/
//
// Moodle is free software: you can redistribute it and/or modify
// it under the terms of the GNU General Public License as published by
// the Free Software Foundation, either version 3 of the License, or
// (at your option) any later version.
//
// Moodle is distributed in the hope that it will be useful,
// but WITHOUT ANY WARRANTY; without even the implied warranty of
// MERCHANTABILITY or FITNESS FOR A PARTICULAR PURPOSE.  See the
// GNU General Public License for more details.
//
// You should have received a copy of the GNU General Public License
// along with Moodle.  If not, see <https://www.gnu.org/licenses/>.

/**
 * Plugin strings are defined here.
 *
 * @package     local_shopping_cart
 * @category    string
 * @copyright   2021 Wunderbyte GmbH<info@wunderbyte.at>
 * @license     https://www.gnu.org/copyleft/gpl.html GNU GPL v3 or later
 */

defined('MOODLE_INTERNAL') || die();

$string['absolute'] = 'Absolut';
$string['acceptadditionalconditions'] = "Bestätigung zusätzlicher Konditionen verlangen";
$string['acceptadditionalconditions:description'] = "Ohne Häkchen bei den zusätzlichen Konditionen ist buchen nicht möglich.";
$string['accepttermsandconditions'] = "Bestätigung der AGBs verlangen";
$string['accepttermsandconditions:description'] = "Ohne Häkchen bei den AGBs ist buchen nicht möglich.";
$string['accessdenied'] = 'Zugriff verweigert';
$string['accountid'] = 'Zahlungsanbieter-Konto';
$string['accountid:description'] =
        'Wählen Sie aus, über welchen Anbieter (Payment Account) die Zahlungen abgewickelt werden sollen.';
$string['action'] = 'Aktion';
$string['addcoupon'] = 'Gutscheincode hinzufügen';
$string['adddiscounttoitem'] = 'Der Preis dieses Artikels kann entweder um einen absoluten Betrag oder einen Prozentwert reduziert werden,
    nicht aber um beides. Wenn Sie einen negativen Wert als Betrag wählen, wird der Preis um diesen Betrag erhöht.';
$string['addedtocart'] = '{$a} wurde in den Warenkorb gelegt.';
$string['additionalconditions'] = "Zusätzliche Konditionen";
$string['additionalconditions:description'] = "Sie können hier z.B. ein PDF verlinken. Für Übersetzungen verwenden Sie die
 <a href='https://docs.moodle.org/402/de/Multi-language_content_filter' target='_blank'>Moodle Sprachfilter</a>.";
$string['additonalcashiersection'] = 'Text für den Kassa-Bereich';
$string['additonalcashiersection:description'] = 'HTML Shortcodes oder Buchungsoptionen für den Kassabereich hinzufügen. Der Wert muss mindestens einen gültigen Shortcode enthalten, z.B. [allbookingoptions search=1 sort=1 filter=1 all=1] oder [courselist]. Andernfalls wird an der Kassa der Standardwert zusammen mit einer Warnung angezeigt.';
$string['additonalcashiersection:filterdisabled'] = 'Das Plugin "Shortcodes" (filter_shortcodes) ist installiert, aber nicht aktiviert. Die Einstellung "local_shopping_cart | additonalcashiersection" benötigt es, um hier die Liste der verkaufbaren Artikel anzuzeigen.';
$string['additonalcashiersection:filterenable'] = '<a href="{$a}">Filter "Shortcodes" unter "Filter verwalten" auf "An" stellen</a>.';
$string['additonalcashiersection:invalid'] = 'Die Einstellung "local_shopping_cart | additonalcashiersection" enthält keinen gültigen Shortcode, daher wird stattdessen der Standardwert <code>{$a->default}</code> angezeigt. Bitte <a href="{$a->url}">ändern Sie den Wert der Einstellung</a>.';
$string['additonalcashiersection:nofilter'] = 'Das Plugin "Shortcodes" (filter_shortcodes) ist nicht installiert. Die Einstellung "local_shopping_cart | additonalcashiersection" benötigt es, um hier die Liste der verkaufbaren Artikel anzuzeigen.';
$string['additonalcashiersection:nofilterinstall'] = '<a href="{$a}" target="_blank" rel="noopener noreferrer">Plugin filter_shortcodes installieren</a>.';
$string['addon'] = 'Zusätzliche Zeit festlegen';
$string['addon:description'] = 'Zeit, die zur Ablaufzeit hinzugefügt wird, nachdem der Checkout-Prozess gestartet wurde';
$string['addresses:addnew'] = 'Neue Adresse eingeben';
$string['addresses:billing'] = 'Rechnungsadresse';
$string['addresses:button'] = 'Weiter zur Adresseingabe';
$string['addresses:change'] = 'Adresse ändern';
$string['addresses:confirm:multiple'] = 'Ausgewählte Adressen verwenden';
$string['addresses:confirm:single'] = 'Ausgewählte Adresse verwenden';
$string['addresses:delete:description'] = 'Sind sie sich sicher diese Adresse zu löschen?';
$string['addresses:delete:error'] = 'Ein Fehler ist aufgetreten beim Löschen';
$string['addresses:delete:noaddressselected'] = 'Keine Addresse zum löschen ausgewählt';
$string['addresses:delete:selected'] = 'Lösche ausgewählte Adresse';
$string['addresses:delete:submit'] = 'Löschen bestätigen';
$string['addresses:delete:success'] = 'Die Adresse wurde erfolgreich gelöscht';
$string['addresses:edit:selected'] = 'Ausgewählte Adresse bearbeiten';
$string['addresses:feedback'] = 'Bitte hinterlege folgende Addresse: {$a}';
$string['addresses:heading'] = 'Adresse';
$string['addresses:newaddress'] = 'Neue Adresse hinzufügen';
$string['addresses:newaddress:address2:label'] = 'Addresszusatz';
$string['addresses:newaddress:address2:placeholder'] = 'Addresszusatz (optional)';
$string['addresses:newaddress:address:error'] = 'Eine gültige Adresse ist erforderlich';
$string['addresses:newaddress:address:label'] = 'Adresse';
$string['addresses:newaddress:address:placeholder'] = 'Straße und Hausnummer / Stiege (optional) / Türnummer (optional)';
$string['addresses:newaddress:checkasdefault'] = 'Als meine standard Adresse setzen';
$string['addresses:newaddress:city:error'] = 'Bitte gib eine Stadt ein';
$string['addresses:newaddress:city:label'] = 'Stadt';
$string['addresses:newaddress:city:placeholder'] = 'Stadt';
$string['addresses:newaddress:company:error'] = 'Bitte gib einen Firmennamen ein';
$string['addresses:newaddress:company:label'] = 'Company Name';
$string['addresses:newaddress:name:error'] = 'Bitte gib einen Namen ein';
$string['addresses:newaddress:name:label'] = 'Name';
$string['addresses:newaddress:name:placeholder'] = 'Vollständiger Name (Vor- und Nachname)';
$string['addresses:newaddress:saved'] = 'Die Adresse wurde hinzugefügt';
$string['addresses:newaddress:state:choose'] = 'Wählen...';
$string['addresses:newaddress:state:error'] = 'Bitte wähle ein Land';
$string['addresses:newaddress:state:label'] = 'Land';
$string['addresses:newaddress:state:placeholder'] = 'Tippe um ein land auszuwählen';
$string['addresses:newaddress:submit'] = 'Hinzufügen';
$string['addresses:newaddress:updated'] = 'Addresse erfolgreich geändert';
$string['addresses:newaddress:zip:error'] = 'Ungültige Postleitzahl';
$string['addresses:newaddress:zip:label'] = 'PLZ';
$string['addresses:newaddress:zip:placeholder'] = 'Postleitzahl';
$string['addresses:pagetitle'] = 'Adresse';
$string['addresses:saveaddress:submit'] = 'Adresse speichern';
$string['addresses:select'] = 'Wähle eine {$a}';
$string['addresses:selectionrequired'] = 'Bitte wähle eine Adresse um fortzufahren';
$string['addresses:shipping'] = 'Lieferadresse';
$string['addresses_required:desc'] = 'Adresse während dem Checkout abfragen';
$string['addresses_required:title'] = 'Adresseingabe aktivieren';
$string['addtocart'] = 'In den Warenkorb';
$string['addtocartitem'] = 'In den Warenkorb: {$a}';
$string['allowchooseaccount'] = 'Erlaube andere Zahlungsanbieter';
$string['allowchooseaccount_desc'] = 'Bei jedem Artikel können individuelle und abweichende Anbieter angegeben werden.';
$string['allowcustombookingfee'] = 'Artikelspezifische Buchungsgebühr erlauben';
$string['allowcustombookingfee_desc'] = 'Artikel (z. B. Buchungsoptionen) können in ihrem Einstellungsformular eine eigene Buchungsgebühr festlegen. Sie übersteuert die globale und die Kostenstellen-Buchungsgebühr; leer bedeutet, dass die globale Gebührenlogik gilt, 0 bedeutet ausdrücklich keine Gebühr. Bei mehreren Artikeln im Warenkorb wird die höchste artikelspezifische Gebühr eingehoben.';
$string['allowinstallment'] = 'Erlaube Ratenzahlungen';
$string['allowinstallment_help'] = 'Bei Ratenzahlungen muss zuerst nur ein Teil des Gesamtbetrags überwiesen werden.';
$string['allowrebooking'] = 'Umbuchen erlauben';
$string['allowrebooking_desc'] = 'Dies ermöglicht es den Nutzer:innen, bereits gekaufte Items umzubuchen.
Die gekauften Items können mit negativem Preis in den Warenkorb gelegt werden und werden bei Umbuchung storniert,
gleichzeitig wird ein neues Item gebucht. Eine Umbuchung mit negativem Gesamtpreis ist nicht möglich.';
$string['allowrebookingcredit'] = 'Umbuchungsgutschrift';
$string['allowrebookingcredit_desc'] = 'Wenn Sie die Umbuchungsgutschrift aktivieren, bekommt ein:e Nutzer:in eine Gutschrift in Höhe der Buchungs- und Stornogebühr gutgeschrieben,
wenn er:sie innerhalb der Stornofrist ein Item storniert und ein anderes bucht.';
$string['alreadyincart'] = 'Das gewählte Item ist bereits im Warenkorb.';
$string['alreadyrefunded'] = 'Bereits rückerstattet: {$a}';
$string['alwaysanswerwithsuccessinverifypurchase'] = 'Immer mit erfolgreich auf im Validierungs Webservice antworten';
$string['alwaysanswerwithsuccessinverifypurchase_desc'] = 'Dieses Feature wird nur von manchen Payment Providern verwendet und kann üblicherweise ignoriert werden.';
$string['amount'] = 'Anzahl';
$string['annotation'] = 'Anmerkung';
$string['annotation_rebook_desc'] = 'Geben Sie eine Anmerkung oder die OrderID der Zahlungstransaktion an, die Sie nachbuchen wollen.';
$string['appliedtoallitemsincart'] = 'Der ausgewählte Zeipunkt des Reservierungsendes wird auf alle Artikel im Warenkorb des/der Nutzer/in angewendet.';
$string['applydiscount'] = 'Rabatt abziehen';
$string['applydiscountitem'] = 'Rabatt für {$a} vergeben';
$string['applytocomponent'] = 'Stornierung an Artikel Plugin melden';
$string['applytocomponent_desc'] = 'Wird ein Artikel irrtümlich doppelt bezahlt, kann das Häkchen entfernt werden um hier zu stornieren, ohne dass die Käuferin aus z.B. dem Kurs ausgeschrieben wird.';
$string['area'] = "Bereich";
$string['at'] = "Österreich";
$string['backtohome'] = 'Zurück zur Überblicksseite';
$string['baseurl'] = 'Basis-URL';
$string['baseurldesc'] = 'Geben Sie die Basis-URL für Ihre Rechnungsplattform ein.';
$string['be'] = "Belgien";
$string['bg'] = "Bulgarien";
$string['bocoursestarttime'] = "Kursbeginn";
$string['booked'] = 'Gebucht';
$string['bookingfee'] = 'Buchungsgebühr';
$string['bookingfee_desc'] = 'Für jede Buchung wird eine Gebühr eingehoben, unabhängig davon, wieviele Artikel gekauft werden und wieiviel sie kosten.';
$string['bookingfeeonlyonce'] = 'Buchungsgebühr nur einmal einheben';
$string['bookingfeeonlyonce_desc'] = 'Die Buchungsgebühr wird nur einmal für jede Nutzer:in eingehoben. Sobald einmal bezahlt wurde, sind alle weiteren Buchungen ohne Buchungsgebühr.';
$string['bookingfeevariable'] = 'Variable Buchungsgebühr';
$string['bookingfeevariable_desc'] = 'Entsprechend der Kostenstelle, können unterschiedliche Buchungsgebühren angegeben werden.';
$string['cachedef_cachebookingpreprocess'] = 'Buchungsvorverarbeitung Cache';
$string['cachedef_cachedcashreport'] = 'Kassajournal-Cache';
$string['cachedef_cachedcouponstable'] = 'Gutscheincode Cache';
$string['cachedef_cacherebooking'] = 'Umbuchungs-Cache (Rebooking Cache)';
$string['cachedef_cacheshopping'] = 'Shopping Cache';
$string['cachedef_cashier'] = 'Kassier Cache';
$string['cachedef_schistory'] = 'Warenkorb-Cache (Shopping Cart History Cache)';
$string['calculateconsumation'] = 'Gutschrift bei Stornierung abzüglich konsumierter Menge.';
$string['calculateconsumation_desc'] = 'Bei Stornierung wird das Guthaben nach der bereits konsumierten Menge des gekauften Guts berechnet.';
$string['calculateconsumationfixedpercentage'] = 'FIXEN Prozentsatz verwenden statt konsumierte Menge anhand der bereits vergangenen Zeit zu berechnen';
$string['calculateconsumationfixedpercentage_desc'] = 'Wenn Sie hier einen Prozentsatz wählen, wird die konsumierte Menge nicht anhand der seit Kursbeginn
 verstrichenen Zeit berechnet, sondern IMMER mit demselben FIXEN Prozentsatz.';
$string['cancelationfee'] = 'Stornierungsgebühr';
$string['cancelationfee:description'] = 'Automatisch vom Guthaben abgezogene Gebühr bei einer Stornierung durch die/den KäuferIn.
                                        -1 bedeutet, dass Stornierung durch Userin nicht möglich ist.';
$string['cancelconfirmation'] = 'Stornierungsbestätigung';
$string['cancelconfirmationshtml'] = 'HTML-Vorlage für Stornierungsbestätigungen';
$string['cancelconfirmationshtmldesc'] = 'Leer lassen, um die gleiche Vorlage wie für Extra-Belege zu verwenden.
Sie können die gleichen Platzhalter wie für die Standardbelege verwenden.';
$string['canceldidntwork'] = 'Fehler beim Stornieren';
$string['canceled'] = 'Storniert';
$string['cancellationsettings'] = 'Stornierungseinstellungen';
$string['cancelpurchase'] = 'Kauf stornieren';
$string['cancelsuccess'] = 'Erfolgreich storniert';
$string['canceluntil'] = 'Stornierbar bis';
$string['canceluntilchanged'] = 'Stornofrist eines Kaufs geändert';
$string['canceluntilchanged_desc'] = 'Nutzer/in mit der ID {$a->userid} hat die Stornofrist des Kaufs mit der ID {$a->historyid} (Artikel {$a->itemid}, {$a->component}, {$a->area}) von Nutzer/in mit der ID {$a->relateduserid} von "{$a->old}" auf "{$a->new}" geändert.';
$string['canceluntilnodeadline'] = 'keine Frist';
$string['cart'] = 'Warenkorb';
$string['cartbadge'] = 'Warenkorb-Badge (einbettbar)';
$string['cartcheckout'] = 'Warenkorb-Checkout (einbettbar)';
$string['cartexpired'] = 'Die Zeit für Ihren Warenkorb ist abgelaufen. Die Artikel wurden aus dem Warenkorb entfernt.';
$string['cartexpiresinminutes'] = 'Ihr Warenkorb läuft in {$a} Minuten ab.';
$string['cartexpiresinoneminute'] = 'Ihr Warenkorb läuft in 1 Minute ab.';
$string['cartisempty'] = 'Ihr Warenkorb ist leer.';
$string['cartisfull'] = 'Ihr Warenkorb ist voll.';
$string['cartitemcount'] = '{$a} Artikel im Warenkorb';
$string['cash'] = 'Bargeld';
$string['cashier'] = 'Kassa';
$string['cashier_manualrebook'] = 'Manuelle Nachbuchung';
$string['cashier_manualrebook_desc'] = 'Manuelle Nachbuchung einer Zahlungstransaktion wurde durchgeführt.';
$string['cashiermanualrebook'] = 'Manuell nachbuchen mit Anmerkung oder TransaktionsID';
$string['cashout'] = 'Barzahlungen';
$string['cashoutamount'] = 'Barzahlungsbetrag';
$string['cashoutamount_desc'] = 'Negative Beträge sind Entnahmen, positive Beträge Einzahlungen.';
$string['cashoutnoamountgiven'] = 'Es können keine Nullbuchungen durchgeführt werden';
$string['cashoutreason'] = 'Grund für die Bartransaktion';
$string['cashoutreason_desc'] = 'Mögliche Gründe: Wechselgeld, Einzahlung etc.';
$string['cashoutreasonnecessary'] = 'Sie müssen einen Grund eingeben.';
$string['cashoutsuccess'] = 'Barzahlung erfolgreich';
$string['cashreport'] = 'Kassajournal';
$string['cashreport:showcustomorderid'] = 'Benutzerdefinierte OrderID statt der normalen OrderID anzeigen';
$string['cashreport:showcustomorderid_desc'] = 'Achtung: Nur aktivieren, wenn ihr Zahlungsgateway-Plugin benutzerdefinierte OrderIDs unterstützt.';
$string['cashreport_desc'] = 'Hier erhalten Sie einen Überblick über alle getätigten Bezahlungen.
Sie können das Kassajournal auch im gewünschten Format exportieren.';
$string['cashreportsettings'] = 'Kassajournal-Einstellungen';
$string['cashtransfer'] = 'Bargeldumbuchung';
$string['cashtransferamount'] = 'Umbuchungsbetrag';
$string['cashtransferamount_help'] = 'Geben Sie einen positiven Wert ein (nicht 0) der beim ersten Kassier abgezogen und beim zweiten Kassier aufaddiert wird.';
$string['cashtransfercashierfrom'] = 'Von Kassa';
$string['cashtransfercashierfrom_help'] = 'Kassier:in, von deren Kassa das Geld entnommen wird';
$string['cashtransfercashierto'] = 'An Kassa';
$string['cashtransfercashierto_help'] = 'Kassier:in, in deren Kassa das Geld hinzugefügt wird';
$string['cashtransfernopositiveamount'] = 'Kein positiver Wert!';
$string['cashtransferreason'] = 'Grund für die Bargeldumbuchung';
$string['cashtransferreason_help'] = 'Geben Sie einen Grund für die Bargeldumbuchung an.';
$string['cashtransferreasonnecessary'] = 'Sie müssen einen Grund für die Bargeldumbuchung angeben!';
$string['cashtransfersuccess'] = 'Bargeldumbuchung erfolgreich';
$string['checkongoingpayments'] = 'Offene Zahlungen automatisch abschließen';
$string['checkongoingpayments_desc'] = 'Beim Öffnen der Kassenseite wird jedes Zahlungs-Plugin, das dies unterstützt, gefragt, ob eine offene Zahlung dieser Person inzwischen abgeschlossen wurde. Diese Zahlung wird dann beendet. Schalten Sie die Funktion aus, um den Zahlungsdienst weniger zu belasten. Offene Zahlungen werden dann nur noch abgeschlossen, wenn die Person vom Zahlungsdienst zurückkehrt oder dieser die Website benachrichtigt.';
$string['checkout'] = '<i class="fa fa-shopping-cart" aria-hidden="true"></i> Weiter zur Bezahlung';
$string['checkout_completed'] = 'Checkout abgeschlossen';
$string['checkout_completed_desc'] = 'Der Benutzer mit der ID {$a->userid} hat den Checkout mit identifier {$a->identifier}
 erfolgreich abgeschlossen';
$string['checkouterrormodaltitle'] = "Es gibt ein Problem mit Ihrer Bestellung:";
$string['checkvatnrcountrycode'] = "Wählen Sie Ihr Land";
$string['checkvatnrnumber'] = "Geben Sie Ihre UID an";
$string['choose'] = 'Auswählen';
$string['choose...'] = 'Auswählen...';
$string['choosedefaultcountry'] = 'Standardland auswählen';
$string['choosedefaultcountrydesc'] = 'Wählen Sie das Standardland für die Rechnungsadresse aus. Dieses wird verwendet,
wenn die Kund/innen keine Angaben zur Rechnungsadresse machen.';
$string['choosehighertimestamp'] = 'Wählen Sie einen späteren Zeitpunkt';
$string['chooseplatform'] = 'Plattform wählen';
$string['chooseplatformdesc'] = 'Wählen Sie Ihre Rechnungsplattform aus.';
$string['completeshoppingcartprecheckout'] = 'Bitte bestätigen Sie noch folgende Felder: {$a}';
$string['component'] = 'Komponente';
$string['confirmadditionalconditions'] = "Zusätzliche Konditionen akzeptieren";
$string['confirmcancelallbody'] = 'Möchten Sie den Kauf für alle aktuellen Käufer:innen wirklich stornieren?
    Folgende Nutzer:innen erhalten den Kaufpreis zurück:
    {$a->userlist}
    Sie können unten die Bearbeitungsgebühr anführen. Diese wird von der rückerstatteten Summe abgezogen.';
$string['confirmcancelallbodyfull'] = 'Möchten Sie diese Buchungsoption wirklich für alle Käufer:innen stornieren?
    Folgende Nutzer:innen erhalten den vollen Kaufpreis zurück:
    {$a->userlist}';
$string['confirmcancelbody'] = 'Möchten Sie diesen Kauf wirklich stornieren? Das lässt sich nicht rückgängig machen.
 Der/die Käufer bekommt den Kaufpreis {$a->price} {$a->currency} abzüglich der Stornierungsgebühr von {$a->cancelationfee} {$a->currency} gutgeschrieben.';
$string['confirmcancelbodyconsumption'] = 'Möchten Sie diesen Kauf wirklich stornieren? Das lässt sich nicht rückgängig machen.
 Der/die Käufer bekommt den Kaufpreis {$a->price} {$a->currency} abzüglich des bereits verbrauchten Anteils von {$a->percentage} und einer
 Stornierungsgebühr von {$a->cancelationfee} {$a->currency} gutgeschrieben: <b>{$a->credit} {$a->currency}</b>
 <br><br>
 <div class="progress">
  <div class="progress-bar progress-bar-striped bg-$bootrapstyle" role="progressbar"
  style="width: {$a->percentage}" aria-valuenow="{$a->percentage}"
  aria-valuemin="0" aria-valuemax="100">{$a->percentage}</div>
 </div>';
$string['confirmcancelbodynocredit'] = 'Möchten Sie diesen Kauf wirklich stornieren? Das lässt sich nicht rückgängig machen.<br>
 Der/die Käufer/in hat den Artikel bereits vollständig konsumiert, der ursprüngliche Preis war {$a->price} {$a->currency}';
$string['confirmcancelbodyuser'] = 'Möchten Sie den Kauf wirklich stornieren?
        Sie bekommen den Kaufpreis ({$a->price} {$a->currency}) abzüglich einer Bearbeitungsgebühr ({$a->cancelationfee} {$a->currency}) als Guthaben: <b>{$a->credit} {$a->currency}{$a->rounded}</b>.';
$string['confirmcancelbodyuserconsumption'] = '<p><b>Möchten Sie den Kauf wirklich stornieren?</b></p>
<p>
Sie erhalten <b>{$a->credit} {$a->currency}{$a->rounded}</b> als Guthaben.<br>
<table class="table table-light table-sm">
<tbody>
    <tr>
      <th scope="row">Originalpreis</th>
      <td align="right"> {$a->price} {$a->currency}</td>
    </tr>
    <tr>
      <th scope="row">Prozentuelle Stornogebühr ({$a->percentage})</th>
      <td align="right"> - {$a->deducedvalue} {$a->currency}</td>
    </tr>
    <tr>
      <th scope="row">Bearbeitungsgebühr</th>
      <td align="right"> - {$a->cancelationfee} {$a->currency}</td>
    </tr>
    <tr>
      <th scope="row">Gutschrift</th>
      <td align="right"> = {$a->credit} {$a->currency}{$a->rounded}</td>
    </tr>
  </tbody>
</table>
</p>
<div class="progress">
  <div class="progress-bar progress-bar-striped bg-$bootrapstyle" role="progressbar"
    style="width: {$a->percentage}" aria-valuenow="{$a->percentage}"
    aria-valuemin="0" aria-valuemax="100">{$a->percentage}
  </div>
</div>';
$string['confirmcancelbodyusernocredit'] = 'Möchten Sie diesen Kauf wirklich stornieren?<br>
 Da Sie den Artikel bereits zur Gänze verbraucht haben, erhalten Sie keine Rückerstattung. (Ursprünglicher Preis: {$a->price} {$a->currency})';
$string['confirmcanceltitle'] = 'Stornierung bestätigen';
$string['confirmpaidback'] = 'Bestätige Auszahlung';
$string['confirmpaidbackbody'] = 'Wollen Sie die Auszahlung bestätigen? Das setzt das Guthaben auf 0.';
$string['confirmpaidbacktitle'] = 'Bestätige Auszahlung';
$string['confirmpayment'] = 'Bezahlung bestätigen';
$string['confirmsellerterms'] = 'Ich akzeptiere die AGB von {$a}';
$string['confirmterms'] = "AGBs akzeptieren";
$string['confirmvatnumbervoluntarily'] = 'Bestätige';
$string['confirmzeropricecheckout'] = 'Bestätige';
$string['confirmzeropricecheckoutbody'] = 'Für diese Buchung ist keine Zahlung notwendig.
Wollen Sie fortfahren und direkt buchen?';
$string['confirmzeropricecheckouttitle'] = 'Jetzt buchen';
$string['costcenterstrings'] = 'Übersetzungen für Kostenstellen';
$string['costcenterstrings_desc'] = 'Übersetzungen für Kostenstellen: Pro Kostenstelle eine Zeile in dem Format: <br>kostenstelle1,Klarname für Kostenstelle 1<br>kostenstelle2,Klarname für Kostenstelle 2';
$string['countmode'] = 'Nutzungen zählen pro';
$string['countmode_help'] = 'Checkout: Ein Checkout zählt als eine Nutzung, egal wie viele Artikel darin rabattiert wurden. Artikel: Jeder rabattierte Artikel zählt als eine Nutzung, ein Checkout mit vier rabattierten Artikeln verbraucht den Gutschein also viermal. Artikel, auf die der Gutschein nicht anwendbar ist, zählen nie.';
$string['countmodecheckout'] = 'Checkout';
$string['countmodeitem'] = 'Artikel';
$string['coupon'] = 'Gutscheincode';
$string['coupon:apply'] = 'Gutschein einlösen';
$string['coupon:entercode'] = 'Gutscheincode eingeben';
$string['couponappliedsuccessfully'] = 'Gutscheincode "{$a}" erfolgreich angewendet.';
$string['couponcodeexists'] = 'Ein Gutschein mit diesem Code existiert bereits.';
$string['couponcostcenter'] = 'Kostenstelle (Anbieter)';
$string['couponcostcenter_help'] = 'Kostenstelle des Anbieters, dem der Gutschein gehört. Der Gutschein rabattiert dann nur Artikel dieser Kostenstelle, und andere Anbieter können denselben Code verwenden. Leer lassen für einen Gutschein, der für alle Artikel der Website gilt.';
$string['couponcouldnotbeapplied'] = 'Gutscheincode "{$a}" konnte nicht angewendet werden.';
$string['coupondiscount'] = 'Gutscheinrabatt';
$string['couponenabled'] = 'Gutscheincode aktiviert';
$string['couponenableddescription'] = 'Sie können Gutscheincodes ausgeben, um Preise zu reduzieren.';
$string['couponexpired'] = 'Gutscheincode abgelaufen';
$string['couponmaxusesperuserreached'] = 'Sie haben diesen Gutscheincode bereits die maximale Anzahl an Malen verwendet.';
$string['couponmaxusesreached'] = 'Dieser Gutscheincode wurde bereits die maximale Anzahl an Malen verwendet.';
$string['couponnotactive'] = 'Dieser Gutscheincode ist nicht aktiv.';
$string['couponnotforitems'] = 'Dieser Gutschein gilt nicht für die Angebote in Ihrem Warenkorb.';
$string['couponnotvalidyet'] = 'Gutscheincode noch nicht gültig';
$string['couponoptin'] = 'Opt-in';
$string['couponoptout'] = 'Opt-out';
$string['couponoptoutitemsnotice'] = 'Es werden nur Artikel angezeigt, die nach Einführung dieser Funktion gespeichert wurden – auch wenn der Gutschein für weitere Artikel gültig sein kann.';
$string['couponremovedsuccessfully'] = 'Gutscheincode "{$a}" erfolgreich entfernt.';
$string['couponsheading'] = 'Gutscheineinstellungen';
$string['couponsheadingdescription'] = 'Gutscheincodes können auf der <a href="{$a}">Gutscheinseite</a> verwaltet werden.';
$string['couponsprofeaturenotice'] = 'Gutscheine sind eine PRO-Funktion. Bitte aktivieren Sie einen gültigen Shopping Cart PRO-Lizenzschlüssel, um sie zu nutzen.';
$string['coupontype'] = 'Gutscheintyp';
$string['coupontype_help'] = 'Opt-out: Der Gutschein gilt für alle Artikel im Warenkorb, außer ein Artikel schließt ihn in seiner Artikel-Konfiguration explizit aus. Opt-in: Der Gutschein gilt nur für Artikel, die ihn in ihrer Artikel-Konfiguration explizit aktivieren – ohne zugeordnete Artikel hat er keine Wirkung.';
$string['couponusedfororder'] = 'Gutscheincode "{$a}" wurde für diese Bestellung verwendet.';
$string['credit'] = 'Guthaben:';
$string['creditnotmatchbalance'] = 'Summe der Guthaben in Tabelle local_shopping_cart_credits stimmt nicht mit dem letzten Saldo (balance) überein!
Möglicherweise haben Sie doppelte oder fehlerhafte Einträge in der credits-Tabelle für den User mit userid {$a}.';
$string['creditpaidback'] = 'Guthaben ausgezahlt';
$string['credits'] = "Guthaben";
$string['creditsmanager'] = 'Guthaben-Manager';
$string['creditsmanager:correctcredits'] = 'Guthaben korrigieren';
$string['creditsmanager:infotext'] = 'Guthaben für  <b>{$a->username} (ID: {$a->userid})</b> auf- oder abbuchen.';
$string['creditsmanager:payback'] = 'Guthaben zurückbezahlen';
$string['creditsmanagercredits'] = 'Korrekturwert bzw. auszubezahlendes Guthaben';
$string['creditsmanagercredits_help'] = 'Wenn Sie "Guthaben korrigieren" gewählt haben, geben Sie hier den Korrekturwert ein.
Beispiel: Ein/e Benutzer/in hat 110 Euro Guthaben, sollte aber nur 100 Euro Guthaben haben. In diesem Fall beträgt der Korrekturwert -10.
Wenn Sie "Guthaben zurückbezahlen" ausgewählt haben, geben Sie hier den zurückzubezahlenden Betrag ein und geben Sie an, ob Sie in bar oder
per Banküberweisung zurückbezahlen möchten.';
$string['creditsmanagercreditscostcenter'] = 'Kostenstelle der das Guthaben zugeordnet wird';
$string['creditsmanagercreditscostcenter_help'] = 'Wählen Sie die Kostenstellen, für welche das Guthaben in Zukunft eingelöst werden kann. Wenn Sie dieses Feld leer lassen, hängt es von den Einstellungen ab, ob es für alle oder nur für eine bestimmte Kostenstelle eingelöst werden kann.';
$string['creditsmanagermode'] = 'Was möchten Sie tun?';
$string['creditsmanagerreason'] = 'Grund';
$string['creditsmanagersuccess'] = 'Guthabenbuchung wurde durchgeführt.';
$string['creditsused'] = 'Guthaben eingelöst';
$string['creditsusedannotation'] = 'Extra-Zeile für eingelöstes Guthaben';
$string['credittopayback'] = 'Guthaben (vor Abzug der Stornogebühr)';
$string['currency'] = 'Währung';
$string['cy'] = "Zypern";
$string['cz'] = "Tschechien";
$string['dailysums:downloadpdf'] = 'Tageseinnahmen als PDF herunterladen';
$string['dailysums:from'] = 'Von';
$string['dailysums:periodhint'] = 'gewählte Minuten jeweils bis zur 59. Sekunde';
$string['dailysums:to'] = 'Bis';
$string['dailysums:to_help'] = 'Die gewählte Minute wird immer vollständig berücksichtigt, also bis zur 59. Sekunde. Eine Abfrage bis 14:30 umfasst damit alle Buchungen bis einschließlich 14:30:59.';
$string['dailysums:wholedayhint'] = 'bis einschließlich 23:59:59';
$string['dailysumspdfhtml'] = 'HTML-Vorlage für die Erstellung des Tagessumen-PDFs';
$string['dailysumspdfhtml:description'] = 'Geben Sie HTML-Code ein, der als Vorlage für die Erstellung des Tagessumen-PDFs verwendet werden soll.
Sie können die folgenden Platzhalter verwenden: [[title]], [[date]] (der Tag bzw. der gewählte Zeitraum, inklusive Hinweis, dass die gewählten Minuten jeweils bis zur 59. Sekunde zählen, z. B. "bis einschließlich 23:59:59"), [[totalsum]], [[totalcash]], [[printdate]], [[currency]], [[online]], [[cash]], [[creditcard]], [[debitcard]],
[[manual]], [[creditspaidbackcash]], [[creditspaidbacktransfer]].<br>
Lassen Sie das Feld leer, um die Standard-Vorlage zu verwenden.';
$string['de'] = "Deutschland";
$string['decreaseamount'] = 'Anzahl von {$a} verringern';
$string['deductible'] = 'Abziehbar:';
$string['defaultcostcenterforcredits'] = 'Standard Kostenstelle zur Einlösung von Guthaben';
$string['defaultcostcenterforcredits_desc'] = 'Ist keine Kostenstelle angegeben, können Guthaben für Artikel dieser Kostenstelle eingelöst werden. Wird hier kein Wert eingegeben, können Guthaben ohne angegebene Kostenstelle für alle Artikel eingelöst werden.';
$string['defaultcurrency'] = 'Standard-Rechnungswährung';
$string['defaultcurrency_desc'] = 'Transaktionswährung für ERPNext-Rechnungen. EUR behält das bisherige Verhalten bei; andere Währungen werden verwendet, wenn ein Aufrufer eine Währung übergibt (z. B. USD vom Marketplace).';
$string['defaulttaxcategory'] = 'Standard Steuerkategorie';
$string['defaulttaxcategory_desc'] =
        'Standard-Steuerkategorie, die verwendet wird, wenn das Cart-Item diese nicht explizit angibt (z.B. "A")';
$string['definefeesforcostcenters'] = 'Preise entsprechend der Kostenstellen angeben.';
$string['definefeesforcostcenters_desc'] = 'Bitte im folgenden Format eingeben:<br>
  Kostenstelle1:3.5<br>
  Kostenstelle2:5<br>
  Kostenstelle3:0 ';
$string['delete'] = 'löschen';
$string['deletecreditcash'] = 'Ausbezahlt bar';
$string['deletecredittransfer'] = 'Ausbezahlt überwiesen';
$string['deleteitem'] = '{$a} aus dem Warenkorb entfernen';
$string['deleteledger'] = "Lösche das Zahlungsjournal wenn ein/e NutzerIn das Löschen ihrer Daten verlangt";
$string['deleteledgerdescription'] = "Das Zahlungsjournal enthält Zahlungsinformationen, die aus rechtlichen Gründen womöglich erhalten bleiben müssen.";
$string['disablecredits'] = 'Guthaben für Kunden abschalten';
$string['disablecredits_desc'] = 'Es entsteht kein Guthaben mehr (Storno, Teilerstattung, nicht lieferbare Artikel). Kunden sehen kein Guthaben und können nicht damit bezahlen. Zurückzuzahlendes Geld wird stattdessen den Administrator/innen gemeldet. Kassierer/innen sehen bestehende Guthaben weiterhin.';
$string['discount'] = 'Rabatt';
$string['discountabsolute'] = 'Betrag';
$string['discountabsolute_help'] = 'Reduziere den Preis um diesen Betrag, z.B. "15". Keine Währung eingeben.';
$string['discountpercent'] = 'Prozent';
$string['discountpercent_help'] = 'Reduziere den Preis um diesen Prozentwert, z.B. "10". Kein %-Zeichen eingeben.';
$string['discounttype'] = 'Rabatttyp';
$string['dk'] = "Dänemark";
$string['downloadcashreportlimit'] = 'Download-Limit festlegen';
$string['downloadcashreportlimitdesc'] = 'Geben Sie die maximale Anzahl an Zeilen ein, die beim Download des Kassajournals heruntergeladen werden sollen.
Dies kann Download-Problem bei zu großen Datenmengen beheben.';
$string['downpayment'] = "Anzahlung";
$string['downpayment_help'] = 'Dieser Betrag muss am Anfang überweisen werden. Die Restsumme erst später.';
$string['duedate'] = 'Letztes Zahlungsdatum';
$string['duedate_help'] = 'An diesem Datum muss der volle Betrag überwiesen werden.
Liegt das Datum 100 Tage in der Zukunft und es sind zwei Teilzalungen eingestellt,
muss - nach der ersten Zahlung - die Hälfte des offenen Betrags nach 50 Tagen
und der Rest nach 100 Tagen bezahlt werden.';
$string['duedatevariable'] = 'Fällig N Tage nach erster Anzahlung';
$string['duedatevariable_help'] = 'Anzahl Tage NACH der ersten Anzahlung nach denen der volle Betrag überwiesen worden sein muss. Achtung: Der Kursstart kann auch der Start des Semesters sein, je nach Plugin-Einstellung "canceldependenton"';
$string['duplicate_purchase'] = 'Doppelter Kauf';
$string['editcoupon'] = 'Gutschein bearbeiten';
$string['ee'] = "Estland";
$string['el'] = "Griechenland";
$string['email'] = 'E-Mail';
$string['embedheading'] = 'Einbetten (iframe)';
$string['embedheadingdescription'] = 'Einstellungen für Warenkorb-Ansichten (Badge, Checkout), die per iframe auf externen Websites über den Embed-Endpoint eines Verkäufer-Plugins angezeigt werden.';
$string['embedredirectallowlist'] = 'Erlaubte Weiterleitungsziele';
$string['embedredirectallowlist_desc'] = 'Ein URL-Präfix pro Zeile. Wenn eine eingebettete Warenkorb-Ansicht ein Checkout- oder Success-Weiterleitungsziel überschreibt, wird dieses nur akzeptiert, wenn es mit einem dieser Präfixe beginnt; sonst gilt das Moodle-Standardziel. Leer lassen, um alle Überschreibungen zu verbieten. Beispiel: https://www.example.com/';
$string['enableinstallments'] = 'Ermögliche Ratenzahlungen';
$string['enableinstallments_desc'] = 'Für jeden verkauften Artikel kann eingestellt werden, ob Ratenzahlungen möglich sind und zu welchen Konditionen.';
$string['enablesubscriptioncancelobserver'] = 'Verarbeitung von subscription_cancelled-Zahlungsereignissen aktivieren';
$string['enablesubscriptioncancelobserver_desc'] = 'Wenn aktiviert, lauscht der Warenkorb auf Zahlungsanbieter-Ereignisse mit dem Namen "subscription_cancelled" und storniert die zugehörigen Warenkorb-Käufe. Standardmäßig deaktiviert.';
$string['enablesubscriptionrenewals'] = 'Wiederkehrende Abo-Zahlungen erfassen';
$string['enablesubscriptionrenewals_desc'] = 'Wenn aktiviert, nimmt der Warenkorb Rechnungsereignisse des Zahlungsanbieters an seinem eigenen Webhook-Endpunkt entgegen (local/shopping_cart/webhooks/stripe.php?accountid=ID) und erfasst jede wiederkehrende Zahlung eines über den Warenkorb gekauften Abos: einen Kassenbuch-Eintrag je Artikel, ein Ereignis und eine Rechnung auf der konfigurierten Rechnungsplattform. Den Endpunkt je Zahlungskonto mit cli/register_stripe_webhook.php registrieren. Standardmäßig deaktiviert.';
$string['enabletax'] = 'MWSt aktivieren';
$string['enabletax_desc'] = 'Soll MWSt im Wartenkorb angezeigt und verwendet werden';
$string['endbeforestart'] = 'Das Enddatum muss nach dem Startdatum liegen.';
$string['enddate'] = 'Enddatum';
$string['entervatnr'] = 'Sie können Ihre Umsatzsteuer-ID eingeben, wenn Sie für ein Unternehmen einkaufen.';
$string['erpnext'] = 'ERPNext';
$string['erpnext_content'] = 'Sehr geehrte Kundin, sehr geehrter Kunde,<br><br>Im Anhang finden Sie Ihre Rechnung.<br><br>Mit freundlichen Grüßen,<br>Wunderbyte Support Team';
$string['erpnext_reference_doctype'] = 'Sales Invoice';
$string['erpnext_subject'] = 'Ihre Rechnung';
$string['erpnextpaymentaccount'] = 'ERPNext-Zahlungskonto';
$string['erpnextpaymentaccount_desc'] = 'Konto in ERPNext, auf das die Zahlung jeder Shop-Rechnung gebucht wird, damit die Rechnung als bezahlt gilt, z. B. "2820 - Stripe - WB". Verwenden Sie das Konto, auf das der Zahlungsanbieter auszahlt. Leer lassen, um das Standard-Bankkonto der ERPNext-Firma zu verwenden.';
$string['erpnextrequestfailed'] = 'Anfrage an ERPNext fehlgeschlagen: {$a}';
$string['error:alreadybooked'] = 'Sie haben diesen Artikel bereits gebucht.';
$string['error:alreadybookedtitle'] = 'Bereits gebucht';
$string['error:cancelationfeetoohigh'] = 'Stornogebühr darf nicht größer sein als der zurückerstattete Betrag!';
$string['error:capabilitymissing'] = 'FEHLER: Ihnen fehlt eine erforderliche Berechtigung.';
$string['error:cashiercapabilitymissing'] = 'FEHLER: Ihnen fehlt die Berechtigung zum Erstellen von Kassenbelegen.';
$string['error:choosevalue'] = 'Sie müssen hier einen Wert auswählen.';
$string['error:costcentersdonotmatch'] = 'Diese Kurse können nicht gemeinsam gebucht werden.';
$string['error:costcentertitle'] = 'Andere Kostenstelle';
$string['error:creditsdisabled'] = 'Guthaben ist auf dieser Website abgeschaltet.';
$string['error:dailysums:rangeinvalid'] = 'Das Ende des Zeitraums darf nicht vor dem Beginn liegen.';
$string['error:fullybooked'] = 'Sie können nicht mehr buchen, da bereits alle Plätze belegt sind.';
$string['error:fullybookedtitle'] = 'Ausgebucht';
$string['error:gatewaymissingornotsupported'] = 'Sie haben entweder noch kein Zahlungs-Gateway eingerichtet
oder das eingerichtete Zahlungsgateway wird nicht unterstützt.';
$string['error:generalcarterror'] = 'Sie können dieses Item aufgrund eines Fehlers nicht in den Warenkorb legen.
Bitte wenden Sie sich an einen Administrator.';
$string['error:invoicenumberlocked'] = 'Es konnte keine Rechnungsnummer vergeben werden, weil gerade eine andere Rechnung nummeriert wird. Bitte erneut versuchen.';
$string['error:mustnotbeempty'] = 'Darf nicht leer sein.';
$string['error:negativevaluenotallowed'] = 'Bitte einen positiven Wert eingeben.';
$string['error:nofieldchosen'] = 'Sie müssen ein Feld auswählen.';
$string['error:nopaymentaccount'] = 'Das Angebot „{$a}“ kann derzeit nicht gekauft werden, weil es kein gültiges Zahlungskonto hat. Bitte wenden Sie sich an den Anbieter.';
$string['error:nopaymentaccounttitle'] = 'Angebot nicht verfügbar';
$string['error:noreason'] = 'Bitte geben Sie einen Grund an.';
$string['error:notpositive'] = 'Bitte geben Sie eine positive Zahl ein.';
$string['error:paymentaccountsdonotmatch'] = 'You already have an item with a different payment account in your cart.
You have to buy this item separately!';
$string['error:paymentaccountsdonotmatchseller'] = 'Ihr Warenkorb enthält Angebote von {$a}. Bitte schließen Sie zuerst den Kauf ab oder leeren Sie den Warenkorb.';
$string['error:paymentaccounttitle'] = 'Different payment account';
$string['error:sellertermsnotaccepted'] = 'Bitte akzeptieren Sie vor dem Bezahlen die AGB des Verkäufers.';
$string['error:useonlyonefield'] = 'Sie können jeweils nur eines dieser Felder nutzen';
$string['errorinvalidvatdatadescription'] = 'Beide Felder müssen ausgefüllt werden';
$string['errorinvalidvatdatatitle'] = 'Ungültige Eingabewerte';
$string['errorinvalidvatnr'] = 'Die übermittelte UID {$a} ist ungültig';
$string['errorselectcountry'] = 'Bitte Land auswählen';
$string['errorvatnrrequestlimit'] = 'Die UID-Prüfung ist vorübergehend nicht verfügbar, da das Anfragelimit erreicht wurde. Bitte versuchen Sie es in ein paar Minuten erneut.';
$string['errorvatnrserviceunavailable'] = 'Der UID-Prüfdienst ist derzeit nicht verfügbar. Bitte versuchen Sie es später erneut.';
$string['es'] = "Spanien";
$string['eu'] = "Europäische Union";
$string['expirationtime'] = 'Anzahl Minuten für Ablauf des Warenkorbs';
$string['expirationtime:description'] = 'Wie lange darf sich eine Buchung maximal im Warenkorb befinden?';
$string['extrareceipt'] = 'Extra-Beleg';
$string['extrareceipts'] = 'Buchungsbestätigungen auch für Extra-Zeilen im Kassajournal (z.B. "Guthabenrückzahlung bar") erstellen.';
$string['extrareceiptshtml'] = 'HTML-Vorlage für Extra-Zeilen im Kassajournal';
$string['extrareceiptshtmldesc'] = 'Lassen Sie dieses Feld leer, wenn Sie die gleiche Vorlage wie für normale Buchungsbestätigungen verwenden möchten.
Sie können die selben Platzhalter wie bei den normalen Buchungsbestätigungen verwenden.';
$string['failure'] = 'Fehler.';
$string['fi'] = "Finnland";
$string['firstname'] = 'Vorname';
$string['fixedpercentageafterserviceperiodstart'] = 'Fixen Prozentsatz erst ab dem vom Plugin zur Verfügung gestellten Start der Service-Periode abziehen';
$string['fixedpercentageafterserviceperiodstart_desc'] = 'Aktivieren Sie diese Einstellungn, wenn der Prozentsatz erst ab einer bestimmten Start-Zeit
 abgezogen werden soll (muss im entsprechenden Plugin konfiguriert werden, z.B. Kursbeginn oder Semesterbeginn).';
$string['floatonly'] = 'Nur Dezimalzahlen werden akzeptiert. Das richtige Trennzeichen hängt von Ihrem System ab.';
$string['foo'] = 'foo';
$string['for'] = "für";
$string['fr'] = "Frankreich";
$string['furtherpayments'] = 'Weitere Zahlungen';
$string['gateway'] = 'Gateway';
$string['gb'] = "Vereinigtes Königreich";
$string['generalsettingspagetitle'] = 'Allgemeine Shopping Cart Einstellungen';
$string['getrefundforcredit'] = 'Das Guthaben kann für einen zukünftigen Kauf genutzt werden.';
$string['globalcurrency'] = 'Währung';
$string['globalcurrencydesc'] = 'Wählen Sie die Währung für Preise aus.';
$string['guestautocreatepatterns'] = 'Seitenmuster für automatische Erstellung (optional)';
$string['guestautocreatepatterns:description'] = 'Optional. Ein lokaler Pfad pro Zeile, z. B. /, /my, /course/view.php. Verwenden Sie * als Suffix für Präfix-Matching, z. B. /course/*. Query-Parameter schränken auf eine konkrete Seite ein, z. B. /mod/page/view.php?id=5. Ist mindestens ein Muster gesetzt, wird bereits ein Gast-Benutzer erstellt, sobald ein anonymer Besucher (auch mit Site-Gast-Session) eine passende Seite öffnet – noch bevor etwas in den Warenkorb gelegt wird. Leer lassen, um Gast-Benutzer nur beim Hinzufügen zum Warenkorb zu erstellen. Das Sammelmuster * (bzw. /*) ist bewusst eingeschränkt: Es löst nur auf der Startseite, dem Dashboard (/my) und auf Aktivitätsseiten unterhalb von /mod aus. Alle anderen Seiten erstellen über das Sammelmuster nie einen Gast-Benutzer; bei Bedarf als explizites Muster (z. B. /course/*) eintragen.';
$string['guestcheckout:alreadyregistered'] = 'Bereits registriert? Einloggen';
$string['guestcheckout:email'] = 'E-Mail-Adresse';
$string['guestcheckout:emailexists'] = 'Ein Konto mit dieser E-Mail-Adresse existiert bereits.
 Bitte <a href="{$a->loginurl}">melden Sie sich an</a>, um fortzufahren.';
$string['guestcheckout:emailplaceholder'] = 'ihre@email.com';
$string['guestcheckout:errorinvalidemail'] = 'Bitte geben Sie eine gültige E-Mail-Adresse ein.';
$string['guestcheckout:errormissingfields'] = 'Bitte füllen Sie Vorname, Nachname und E-Mail-Adresse aus.';
$string['guestcheckout:feedbackregister'] = 'Bitte vervollständigen Sie die Registrierung oder melden Sie sich mit Ihrem bestehenden Konto an.';
$string['guestcheckout:firstname'] = 'Vorname';
$string['guestcheckout:firstnameplaceholder'] = 'Vorname';
$string['guestcheckout:lastname'] = 'Nachname';
$string['guestcheckout:lastnameplaceholder'] = 'Nachname';
$string['guestcheckout:passwordresetemail'] = 'Hallo {$a->firstname},

 Ihr Kauf wurde erfolgreich abgeschlossen. Wir haben ein Moodle-Konto für Sie erstellt.

 Um Ihr Passwort zu setzen und sich zum ersten Mal anzumelden, folgen Sie bitte diesem Link:
 {$a->reseturl}

 Ihr Anmeldename ist die E-Mail-Adresse, die Sie beim Checkout angegeben haben.';
$string['guestcheckout:passwordresetemailsubject'] = 'Ihr neues Konto';
$string['guestcheckout:registertab'] = 'Registrieren & zur Kasse';
$string['guestcheckout:registrationdesc'] = 'Bitte geben Sie Ihren Namen und Ihre E-Mail-Adresse an, um die Registrierung abzuschließen.
 Nach dem Kauf erhalten Sie eine E-Mail, um Ihr Passwort zu setzen.';
$string['guestcheckout:registrationtitle'] = 'Ihre Kontaktdaten';
$string['guestcheckoutrole'] = 'Rolle für Gast-Checkout-Benutzer';
$string['guestcheckoutrole:description'] = 'Die Systemrolle, die jedem temporären Gast-Checkout-Benutzer zugewiesen wird. Voreingestellt ist die eingebaute Rolle „Authentifizierte:r Nutzer:in", die einem Gast dieselben Grundrechte wie jedem eingeloggten Benutzer gibt. Ist das zu weitreichend, legen Sie eine eigene Rolle an (Website-Administration → Nutzer/innen → Rollen definieren), die nur das Nötige zum Stöbern und Kaufen erlaubt – etwa nur local/shopping_cart:canbuy plus die für den Checkout benötigten Fähigkeiten – und wählen Sie diese hier aus. Die gewählte Rolle wird auf Systemebene zugewiesen, solange das temporäre Konto besteht, und bleibt erhalten, wenn das Konto nach dem Kauf in ein dauerhaftes Konto umgewandelt wird.';
$string['guestoncheckout'] = 'Gast-Checkout aktivieren';
$string['guestoncheckout:description'] = 'Hauptschalter für den Gast-Checkout. Wenn aktiviert, können nicht eingeloggte Besucher Elemente zum Warenkorb hinzufügen und den Checkout durchlaufen, ohne sich vorher anzumelden – als ein einziges, einheitliches Verhalten (es gibt keinen separaten Schalter „Gast-Benutzer erstellen").
 Konkret bewirkt die Aktivierung: (1) Legt ein anonymer Besucher ein Element in den Warenkorb, wird automatisch ein temporäres Moodle-Benutzerkonto erstellt und der Besucher als dieser Benutzer eingeloggt; (2) das temporäre Konto erhält die unter „Rolle für Gast-Checkout-Benutzer" konfigurierte Rolle; (3) schließt der Besucher den Kauf ab, werden Vorname, Nachname und E-Mail im Checkout erfasst, das Konto wird in ein dauerhaftes umgewandelt und eine E-Mail zum Setzen des Passworts versendet; (4) ohne Kauf wird das temporäre Konto nach 24 Stunden automatisch gelöscht.
 Optional können Sie über die „Seitenmuster für automatische Erstellung" unten Gast-Benutzer bereits beim Öffnen bestimmter Seiten erstellen lassen.';
$string['history'] = "Käufe";
$string['hr'] = "Kroatien";
$string['hu'] = "Ungarn";
$string['id'] = 'ID';
$string['identifier'] = 'TransaktionsID';
$string['ie'] = "Irland";
$string['incart'] = 'Im Warenkorb';
$string['incartitem'] = 'Im Warenkorb: {$a}';
$string['incorrectnumberofpayments'] = 'Preis muss ohne Restbetrag durch die Anzahl der Zahlungen teilbar sein.';
$string['increaseamount'] = 'Anzahl von {$a} erhöhen';
$string['initialtotal'] = 'Preis: ';
$string['installment'] = "Ratenzahlung";
$string['installmentpaymentisdue'] = 'Nicht vergessen: {$a->itemname}, {$a->price} {$a->currency}. <a href="/local/shopping_cart/installments.php">Bitte hier zahlen</a>';
$string['installmentpaymentwasdue'] = 'Nicht vergessen: {$a->itemname}, {$a->price} {$a->currency}. <a href="/local/shopping_cart/installments.php">Bitte hier zahlen</a>';
$string['installments'] = "Ratenzahlungen";
$string['installmentsettings'] = 'Einstellungen Ratenzahlungen';
$string['insteadof'] = "anstatt";
$string['invalidabsolute'] = 'Der absolute Rabatt darf nicht negativ sein.';
$string['invalidcountmode'] = 'Ungültiger Zählmodus für Gutscheinnutzungen.';
$string['invalidcouponcode'] = 'Ungültiger Gutscheincode.';
$string['invalidmaxnumber'] = 'Die maximale Anzahl an Verwendungen darf nicht negativ sein. 0 bedeutet unbegrenzt.';
$string['invalidpercentage'] = 'Bitte geben Sie einen Wert zwischen 0 und 100 ein.';
$string['invoicecreationfailed'] = 'Rechnungserstellung fehlgeschlagen';
$string['invoicecreationfailed_desc'] = 'Erstellen, Buchen oder Bezahlen der Rechnung für den Kauf mit Identifier {$a->identifier} von Nutzer/in {$a->userid} ist fehlgeschlagen (Rechnung: {$a->invoiceid}, verbleibende Versuche: {$a->attemptsleft}): {$a->error}';
$string['invoicenumbercostcenters'] = 'Rechnungsnummernkreis pro Kostenstelle';
$string['invoicenumbercostcenters_desc'] = 'Eine Zeile pro Kostenstelle mit eigenen, lückenlosen Rechnungsnummern: <code>Kostenstelle|Präfix|erste Nummer</code>, z. B. <code>Yoga Anna|YA-|1</code>. Stornorechnungen nutzen denselben Nummernkreis. Kostenstellen ohne Zeile nutzen den Nummernkreis der Website oben, außer ein Plugin legt einen fest.';
$string['invoicingplatformdescription'] = 'Wählen Sie Ihre bevorzugte Rechnungsplattform aus den folgenden Optionen aus.';
$string['invoicingplatformheading'] = 'Bitte wählen Sie Ihre Rechnungsplattform';
$string['it'] = "Italien";
$string['item_added'] = 'Artikel hinzugefügt';
$string['item_bought'] = 'Artikel gekauft';
$string['item_canceled'] = 'Artikel storniert';
$string['item_deleted'] = 'Artikel gelöscht';
$string['item_expired'] = 'Zeit für Artikel im Warenkorb abgelaufen';
$string['item_notbought'] = 'Artikel konnte nicht gekauft werden';
$string['item_refunded'] = 'Artikel erstattet';
$string['item_refunded_desc'] = '{$a->amount} {$a->currency} wurden an die Person mit der ID {$a->userid} zurückgezahlt ({$a->status}).';
$string['itemalreadyowned'] = 'Doppelter Kauf, gutgeschrieben';
$string['itemalreadyownedannotation'] = 'Der Artikel "{$a->itemname}" aus Bestellung {$a->identifier} wurde ein zweites Mal bezahlt. Die Nutzerin oder der Nutzer besaß ihn bereits, es wurde nichts geliefert und der Betrag wurde gutgeschrieben.';
$string['itemcanceled'] = 'Nutzer/in mit der id {$a->userid} hat Aritkel {$a->itemid} {$a->component} für die Nutzer/in mit der id {$a->relateduserid} storniert';
$string['itemcouldntbebought'] = 'Artikel {$a} konnte nicht gekauft werden.';
$string['itemexpired'] = 'Aritkel {$a->itemid} {$a->component} für die Nutzer/in mit der id {$a->relateduserid} ist abgelaufen';
$string['itemid'] = 'ItemID';
$string['itemname'] = 'Artikelname';
$string['itemnotdelivered'] = 'Artikel nicht geliefert, gutgeschrieben';
$string['itemnotdeliveredannotation'] = 'Der Artikel "{$a->itemname}" aus Bestellung {$a->identifier} wurde bezahlt, konnte aber nicht geliefert werden. Der Betrag wurde der Nutzerin oder dem Nutzer gutgeschrieben.';
$string['itempriceisnet'] = 'Preise für Artikel sind Nettopreise: Addiere die Steuer';
$string['itempriceisnet_desc'] = 'Wenn die an den Warenkorb übergebenen Preise Nettopreise sind, dann aktivieren Sie diese Checkbox,
um die Steuern zu den Artikelpreisen hinzuzufügen. Wenn die Artikel die Steuer bereits enthalten und somit Bruttopreise sind,
deaktivieren Sie diese Checkbox, um die Steuer auf der Grundlage des Bruttowertes des Artikels zu berechnen';
$string['lastname'] = 'Nachname';
$string['ledger'] = "Zahlungsjournal";
$string['ledgerinstallment'] = 'Folgende Ratenzahlung wurde geleistet: Zahlung Nummer {$a->id}, Fälligkeit {$a->date}';
$string['legacycheckout'] = 'Klassischer Checkout';
$string['legacycheckout_desc'] = 'Stellt den Checkout so dar wie in der USI-Release-Linie: Die Schritte Adresse, UID-Nummer und AGB verwenden die früheren Vorlagen, die Seite zeigt das flache Layout mit der Kaufhistorie statt der Registerkarten, und im Checkout gibt es kein Gutscheinfeld. Es handelt sich um einen eingefrorenen Stand, daher stehen der Gast-Checkout, die Nicht-EU-Option im UID-Schritt und die Behandlung von Großbritannien als Exportland nicht zur Verfügung, solange die Einstellung aktiv ist.';
$string['licenseactivated'] = 'PRO-Version aktiviert. Lizenz gültig bis {$a}.';
$string['licenseexpired'] = 'Der Lizenzschlüssel ist am {$a} abgelaufen.';
$string['licenseheading'] = 'PRO-Lizenz';
$string['licenseheadingdescription'] = 'Einige Funktionen von Shopping Cart, wie z. B. Gutscheine, erfordern einen gültigen PRO-Lizenzschlüssel.';
$string['licenseinvalid'] = 'Der Lizenzschlüssel ist ungültig.';
$string['licensekey'] = 'Lizenzschlüssel';
$string['licensekeydesc'] = 'Geben Sie hier Ihren Shopping Cart PRO-Lizenzschlüssel ein, um PRO-Funktionen wie Gutscheine zu aktivieren.';
$string['licensewrongproduct'] = 'Dieser Lizenzschlüssel ist für Shopping Cart PRO nicht gültig.';
$string['lt'] = "Litauen";
$string['lu'] = "Luxemburg";
$string['lv'] = "Lettland";
$string['managecoupons'] = 'Gutscheine verwalten';
$string['manualrebookingisallowed'] = 'Manuelles Nachbuchen an der Kassa erlauben';
$string['manualrebookingisallowed_desc'] = 'Mit dieser Einstellung kann die Kassierin Zahlungen nachbuchen,
 die bereits online bezahlt wurden, die aber im Kassajournal fehlen. (<span class="text-danger">Achtung:
 Aktivieren Sie dieses Feature nur, wenn Sie sicher sind, dass Sie es wirklich benötigen. Falsche Handhabung kann
 zu fehlerhaften Einträgen in der Datenbank führen!</span>)';
$string['markedforrebooking'] = 'Fürs Umbuchen markiert';
$string['markforrebooking'] = 'Kurs umbuchen';
$string['maxitems'] = 'Max. Anzahl von Buchungen im Warenkorb';
$string['maxitems:description'] = 'Maximale Anzahl von Buchungen im Warenkorb für den/die Nutzer/in festlegen';
$string['maxnumber'] = 'Maximale Anzahl an Verwendungen';
$string['maxnumber_help'] = 'Maximale Anzahl an Verwendungen über alle Nutzer:innen hinweg. 0 bedeutet unbegrenzt. Gezählt wird anhand des Ledgers gemäß dem Zählmodus.';
$string['maxnumberperuser'] = 'Maximale Anzahl an Verwendungen pro Nutzer:in';
$string['maxnumberperuser_help'] = 'Maximale Anzahl an Verwendungen für eine einzelne Person. 0 bedeutet unbegrenzt. Gezählt wird anhand des Ledgers gemäß dem Zählmodus.';
$string['messageprovider:refundrequired'] = 'Rückzahlung erforderlich, weil Guthaben abgeschaltet ist';
$string['modifyreservationtimeitem'] = 'Reservierungsdauer von {$a} ändern';
$string['modifytimeofdeletiontask'] = 'Bis wann sollen die Artikel im Warenkorb reserviert bleiben?';
$string['modifytimeofdeletiontaskconfirmation'] = 'Artikel sind bis {$a} reserviert';
$string['modulename'] = 'Warenkorb';
$string['mt'] = "Malta";
$string['mycart'] = 'Mein Warenkorb';
$string['nextbutton'] = "Nächster Schritt";
$string['nl'] = "Niederlande";
$string['nobillingaddress'] = 'Rechnungsaddresse für Benutzer/in nicht vorhanden';
$string['nocostcenter'] = 'Keine Kostenstelle';
$string['nofixedpercentage'] = 'Kein fixer Prozentsatz';
$string['noinstallments'] = "Aktuell keine Ratenzahlungen";
$string['noitemsaffected'] = 'Keine Artikel betroffen';
$string['noitemsincart'] = 'Es gibt keine Artikel im Warenkorb';
$string['nolimit'] = 'Kein Limit';
$string['nomulticurrencysupportyet'] = 'Guthaben in mehr als einer Währung wird noch nicht unterstützt. Bitte wenden Sie sich an die Administration der Website.';
$string['noneu'] = "Außereuropäisch (außerhalb der EU)";
$string['nopaymentaccounts'] = '<div class="text-danger font-weight-bold">Kein Zahlungsanbieter-Konto vorhanden!</div>';
$string['nopaymentaccountsdesc'] =
        '<p><a href="{$a->link}" target="_blank">Hier klicken, um ein Zahlungsanbieter-Konto anzulegen.</a></p>';
$string['nopermission'] = "Keine Berechtigung zum Stornieren";
$string['nopermissiontoaccesspage'] = '<div class="alert alert-danger" role="alert">Sie sind nicht berechtigt, auf diese Seite zuzugreifen.</div>';
$string['nopurchasefound'] = 'Kein passender Kauf gefunden.';
$string['notenoughcredits'] = 'Nicht genügend Guthaben vorhanden.';
$string['nouserselected'] = 'Noch niemand ausgewählt';
$string['nousersfound'] = 'Keine Nutzerinnen gefunden.';
$string['novatnr'] = "Keine UID verwenden";
$string['nritems'] = 'Anzahl';
$string['numberofpayments'] = 'Anzahl der Zahlungen';
$string['numberofpayments_help'] = 'Anzahl notwendiger Zahlungen NACH der ersten Zahlung. Bitte beachten Sie, dass Ratenzahlungen nicht möglich sind, wenn nicht genügend Zeit bis zum Kursbeginn verbleibt, unter Berücksichtigung der Anzahl der Zahlungen und der Zeit zwischen den Zahlungen (Admin-Plugin-Einstellung).';
$string['numbersinitemname'] = "Zahlen in Artikelname";
$string['on'] = "am";
$string['onlyone'] = 'Nur einer dieser Werte kann mehr als 0 sein.';
$string['onlywithvatnrnumber'] = "UID ist verpflichtend";
$string['onlywithvatnrnumber_desc'] = "Buchen nur erlauben, wenn eine gültige UID hinterlegt ist.";
$string['optioncancelled'] = 'Buchungsoption storniert';
$string['orderdetails'] = 'Bestellübersicht';
$string['orderid'] = 'OrderID';
$string['orderwithobligationtopay'] = 'Zahlungspflichtig bestellen';
$string['owncountrycode'] = "Land der eigenen Firma";
$string['owncountrycode_desc'] = "Land, in welchem die eigene Firma ansässig ist.";
$string['owncountrytax'] = 'Verwende eigene Steuervorlage';
$string['owncountrytax_desc'] = 'Benutze die Heimatland Steuervorlage für alle europäischen Kunden.';
$string['ownvatnrnumber'] = "UID der eigenen Firma";
$string['ownvatnrnumber_desc'] = "Umsatzsteuer-ID der eigenen Firma.";
$string['paid'] = 'Bezahlt';
$string['paidby'] = 'Bezahlt mit';
$string['paidby:americanexpress'] = 'American Express';
$string['paidby:applepay'] = 'Apple Pay';
$string['paidby:dinersclub'] = 'Diners Club';
$string['paidby:eps'] = 'EPS';
$string['paidby:googlepay'] = 'Google Pay';
$string['paidby:mastercard'] = 'Mastercard';
$string['paidby:unknown'] = 'Unbekannt';
$string['paidby:visa'] = 'VISA';
$string['paidwithcash'] = 'Barzahlung bestätigen';
$string['paidwithcreditcard'] = 'Kreditkartenzahlung bestätigen';
$string['paidwithdebitcard'] = 'Bankomatkartenzahlung bestätigen';
$string['partialrefund:invalidamount'] = 'Eine Teilrückerstattung erfordert einen positiven Betrag.';
$string['partialrefund:nopurchase'] = 'Kein passender Kauf für die Rückerstattung gefunden.';
$string['partialrefund:nothingleft'] = 'Dieser Kauf wurde bereits vollständig rückerstattet.';
$string['pathtoinvoices'] = 'Rechnungspfad';
$string['pathtoinvoices_desc'] = 'Pfad im Moodle Dataroot. Kann z.B. in ein Repository gelegt werden, um direkten Zugang auf die Rechnungen zu haben.';
$string['payment'] = 'Bezahlmethode';
$string['payment_added'] = 'Nutzer/in hat eine Zahlung gestartet';
$string['payment_added_log'] = 'Nutzer/in mit der id {$a->userid} hat für den Aritkel {$a->itemid} {$a->component} für die Nutzer/in mit der id {$a->relateduserid} einen Zahlungsprozess mit dem identifier {$a->identifier} gestartet';
$string['paymentaborted'] = 'Abgebrochen';
$string['paymentbrand'] = 'Marke';
$string['paymentcanceled'] = 'Storno';
$string['paymentcashier'] = 'an der Kassa';
$string['paymentcashier:cash'] = 'in bar an der Kassa';
$string['paymentcashier:creditcard'] = 'mit Kreditkarte an der Kassa';
$string['paymentcashier:debitcard'] = 'mit Bankomatkarte an der Kassa';
$string['paymentcashier:manual'] = 'mit Fehler - manuell nachgebucht';
$string['paymentconfirmed'] = 'Zahlung bestätigt und gebucht.';
$string['paymentconfirmed_desc'] = 'Nutzer/in mit der id {$a->userid} hat für die Nutzer/in mit der id {$a->relateduserid} einen Zahlungsprozess mit dem identifier {$a->identifier} erfolgreich abgeschlossen';
$string['paymentcredits'] = 'mit Guthaben';
$string['paymentdenied'] = 'Zahlung abgelehnt!';
$string['paymentfailed'] = 'Zahlung nicht erfolgreich';
$string['paymentfaileddescription'] = 'Etwas ist mir Ihrer Zahlung schief gelaufen. Bitte versuchen Sie es noch einmal.';
$string['paymentmethod'] = 'Bezahlmethode';
$string['paymentmethodcashier'] = 'Kassa';
$string['paymentmethodcashier:cash'] = 'Kassa (Bar)';
$string['paymentmethodcashier:creditcard'] = 'Kassa (Kreditkarte)';
$string['paymentmethodcashier:debitcard'] = 'Kassa (Bankomatkarte)';
$string['paymentmethodcashier:manual'] = 'Manuell nachgebucht';
$string['paymentmethodcredits'] = 'Guthaben';
$string['paymentmethodcreditscorrection'] = 'Guthabenkorrektur';
$string['paymentmethodcreditspaidbackcash'] = 'Guthabenrückzahlung bar';
$string['paymentmethodcreditspaidbacktransfer'] = 'Guthabenrückzahlung überwiesen';
$string['paymentmethodgatewayrefund'] = 'Erstattung auf das ursprüngliche Zahlungsmittel';
$string['paymentmethodonline'] = 'Online';
$string['paymentmethodpartialrefund'] = 'Teilrückerstattung';
$string['paymentmethodrebookingcreditscorrection'] = 'Guthaben durch Umbuchung';
$string['paymentmethodrefundedexternally'] = 'Außerhalb des Warenkorbs erstattet';
$string['paymentmethodsubscriptionrenewal'] = 'Abo-Verlängerung';
$string['paymentonline'] = 'via Online-Zahlung';
$string['paymentpending'] = 'Keine Rückmeldung';
$string['paymentstatus'] = 'Status';
$string['paymentsuccess'] = 'Erfolg';
$string['paymentsuccessful'] = 'Zahlung erfolgreich!';
$string['paymentsuccessfultext'] = 'Der Zahlungsanbieter hat Ihre Zahlung bestätigt. Vielen Dank für Ihren Kauf!';
$string['pdfahint'] = 'Ist „PDF/A-2b-konforme PDFs erzeugen“ in den Einstellungen des Plugins Wunderbyte Table (local_wunderbyte_table) aktiviert, wird diese Vorlage als PDF/A-2b gerendert: Verwenden Sie die Schriften FreeSans / FreeSerif / FreeMono (Helvetica, Arial → FreeSans; Times → FreeSerif; Courier → FreeMono) und RGB-Bilder (PNG oder JPEG, kein CMYK).';
$string['pending'] = 'Warten...';
$string['pl'] = "Polen";
$string['placeholderlabeldate'] = "";
$string['placeholderlabelitemname'] = "";
$string['placeholderlabelprice'] = " ";
$string['pluginname'] = 'Warenkorb';
$string['previousbutton'] = 'Vorheriger Schritt';
$string['previouspurchases'] = 'Bisherige Käufe';
$string['price'] = 'Preis';
$string['print'] = 'Drucken';
$string['privacy:metadata:local_shopping_cart_guestusers'] = 'Erfasst temporäre Gast-Checkout-Benutzer, bis sie in ein dauerhaftes Konto umgewandelt oder gelöscht werden';
$string['privacy:metadata:local_shopping_cart_guestusers:timecreated'] = 'Zeitstempel, zu dem der Gast-Benutzer erstellt wurde';
$string['privacy:metadata:local_shopping_cart_guestusers:userid'] = 'Die ID des temporären Gast-Benutzers';
$string['privacy:metadata:local_shopping_cart_renewals'] = 'Vom Zahlungsanbieter eingezogene wiederkehrende Abo-Zahlungen.';
$string['privacy:metadata:local_shopping_cart_renewals:amount'] = 'Eingezogener Betrag.';
$string['privacy:metadata:local_shopping_cart_renewals:identifier'] = 'Warenkorb-Identifier des ursprünglichen Kaufs.';
$string['privacy:metadata:local_shopping_cart_renewals:timecreated'] = 'Zeitpunkt der Erfassung der Zahlung.';
$string['privacy:metadata:local_shopping_cart_renewals:userid'] = 'Nutzer/in, deren Abo verlängert wurde.';
$string['privacyheading'] = "Privatsphäreneinstellungen";
$string['privacyheadingdescription'] = "Einstellungen in Verbindung mit den Moodle Privatsphäreneinstellungen";
$string['prolongedpaymenttime'] = 'Verlängerte Reservierungszeit nach Bezahlbeginn';
$string['prolongedpaymenttime_desc'] = 'Möchten Sie, dass beim Start des Bezahlvorgangs der/die Artikel eine bestimmte Dauer im Warenkorb bzw. reserviert bleiben? Geben Sie diese Reservierungsdauer in Minuten an.';
$string['pt'] = "Portugal";
$string['purchasenamemore'] = '{$a->name} + {$a->more} weitere';
$string['rebooking'] = 'Umbuchung';
$string['rebookingalert'] = "Um umzubuchen fügen Sie bitte noch einen weiteren Artikel in Ihrem Einkaufswagen hinzu";
$string['rebookingcredit'] = 'Umbuchungsgutschrift';
$string['rebookingfee'] = 'Umbuchungsgebühr';
$string['rebookingfee_desc'] = 'Für jede Umbuchung wird eine Gebühr eingehoben, wenn die normale Stornoperiode vorbei ist.';
$string['rebookingheading'] = "Umbuchungen";
$string['rebookingheadingdescription'] = "Käufe können unter gewissen Umständen umgebucht werden. Das bedeutet, dass z.B. ein gekaufter Kurs storniert wird. Anstatt eines Guthabens wird sofort auf einen anderen Kurs umgebucht. Dabei fällt keine neuerliche Buchungsgebühr an. Eventuelle Überzahlungen verfallen.";
$string['rebookingidentifier'] = 'Guthaben für Umbuchung mit identifer {$a}';
$string['rebookingmaxnumber'] = "Maximale Anzahl an Umbuchungen";
$string['rebookingmaxnumberdesc'] = "Es werden zum Beispiel nur 3 Umbuchungen innerhalb von 100 Tagen erlaubt";
$string['rebookingnonewitemselected'] = "Sie müssen mindestens ein neues Item wählen, um die Umbuchung zu erlauben.";
$string['rebookingperiod'] = "Umbuchungsperiode";
$string['rebookingperioddesc'] = "Die Zeit, in der die maximale Anzahl von Umbuchungen beschränkt werden kann. Typischerweise die Dauer eines Semesters. Wert in Tagen.";
$string['receipt'] = 'Buchungsbestätigung';
$string['receipt:bookingconfirmation'] = 'Buchungsbest&auml;tigung';
$string['receipt:dayofweektime'] = 'Tag & Uhrzeit';
$string['receipt:location'] = 'Ort';
$string['receipt:name'] = 'Name';
$string['receipt:price'] = 'Preis';
$string['receipt:total'] = 'Gesamtsumme';
$string['receipt:transactionno'] = 'Transaktionsnummer';
$string['receipthtml'] = 'HTML-Vorlage zur Erstellung von Kassenbelegen';
$string['receipthtml:description'] = 'Sie können die folgenden Platzhalter verwenden:
[[price]], [[credits]], [[fee]], [[discount]], [[pos]], [[name]], [[nritems]], [[location]], [[dayofweektime]], [[originalprice]], [[outstandingprice]] zwischen [[items]] und [[/items]].
Außerhalb von [[items]] können Sie auch [[sum]], [[semester]], [[semestername]], [[semestershort]], [[firstname]], [[lastname]], [[mail]], [[address]] (Adresse in einer Zeile, [[addressbreaks]] (Adresse mit Zeilenumbrüchen),
[[date]], [[datetime]], [[invoice_number]] und [[order_number]] verwenden.
Verkäufer (leer ohne Verkäuferdaten): [[seller_name]], [[seller_address]], [[seller_vatid]], [[seller_vatnote]], [[seller_logo]], [[seller_color]], [[platform_note]], [[tax_note]] (Kleinunternehmer- oder Reverse-Charge-Hinweis); Stornorechnungen: [[original_invoice_number]].
Verwenden Sie nur einfaches HTML, das von TCPDF unterstützt wird.';
$string['receipts'] = 'Buchungsbestätigungen';
$string['refund_required'] = 'Rückzahlung erforderlich';
$string['refund_required_desc'] = 'Der Person mit der ID {$a->userid} müssen {$a->amount} {$a->currency} zurückgezahlt werden ({$a->reason}), weil Guthaben abgeschaltet ist.';
$string['refunded'] = 'Erstattet';
$string['refunds:amount'] = 'Betrag';
$string['refunds:confirm'] = 'Extern erstattet';
$string['refunds:intro'] = 'Geld, das Kund:innen zurückbekommen, solange Guthaben abgeschaltet ist. Online-Zahlungen werden automatisch auf das ursprüngliche Zahlungsmittel erstattet; fehlgeschlagene Versuche werden stündlich wiederholt. Zahlungen, die der Warenkorb nicht erstatten kann (Bar, Kassa, andere Anbieter), oder angefochtene Zahlungen müssen außerhalb erstattet werden, z. B. per Überweisung: hier bestätigen, sobald das Geld überwiesen ist.';
$string['refunds:item'] = 'Artikel';
$string['refunds:none'] = 'Es gibt keine offenen Erstattungen.';
$string['refunds:notconfirmable'] = 'Diese Erstattung kann nicht bestätigt werden: Sie ist abgeschlossen oder wartet noch auf den Zahlungsanbieter.';
$string['refunds:note'] = 'Hinweis';
$string['refunds:noteplaceholder'] = 'z. B. Überweisungsreferenz';
$string['refunds:notretryable'] = 'Nur fehlgeschlagene Erstattungen können wiederholt werden.';
$string['refunds:retry'] = 'Erneut versuchen';
$string['refunds:status_external_confirmed'] = 'Extern erstattet';
$string['refunds:status_external_pending'] = 'Extern zu erstatten';
$string['refunds:status_failed'] = 'Fehlgeschlagen';
$string['refunds:status_pending'] = 'Wartet auf den Zahlungsanbieter';
$string['refunds:status_requested'] = 'Angefordert';
$string['refunds:status_succeeded'] = 'Erstattet';
$string['refunds:title'] = 'Offene Erstattungen';
$string['remainingcredit'] = 'Verbleibendes Guthaben:';
$string['remainingtotal'] = 'Preis:';
$string['reminderdaysbefore'] = "Erinnerung x Tage vorher";
$string['reminderdaysbefore_desc'] = "Die eingestellte Anzahl Tage vor fälliger Zahlung erscheint eine Nachricht für die/den Benutzer:in auf Ihrer Seite";
$string['reports'] = 'Berichte';
$string['requireitemaccount'] = 'Zahlungskonto pro Artikel erforderlich';
$string['requireitemaccount_desc'] = 'Artikel können nur in den Warenkorb gelegt werden, wenn sie ein eigenes, gültiges Zahlungskonto haben. Ohne Konto werden sie abgelehnt, statt über das Standard-Zahlungskonto bezahlt zu werden. Für Seiten, auf denen jeder Artikel zu einem Anbieter mit eigenem Zahlungskonto gehört (Marktplatz). Setzt „Erlaube andere Zahlungsanbieter“ voraus.';
$string['reservationuntil'] = 'Reservierung bis:';
$string['restart'] = 'Nächste/r KundIn';
$string['ro'] = "Rumänien";
$string['rounddiscounts'] = 'Rabatte runden';
$string['rounddiscounts_desc'] = 'Rabatte auf ganze Zahlen runden (mathematisch, ohne Nachkommastellen)';
$string['rounded'] = ' (Gerundet)';
$string['roundrefundamount'] = 'Rückerstattungsbetrag runden';
$string['roundrefundamount_desc'] = 'Diese Option aktiviert das Runden des Rückerstattungsbetrags.';
$string['roundrefundamountenabledhint'] = 'Das Runden des Rückerstattungsbetrags ist aktiviert. Der Rückerstattungsbetrag wird auf die nächste ganze Zahl gerundet.';
$string['saveinvoicenumber'] = 'Nur Rechnungsnummer speichern';
$string['sch_bookingfee'] = 'Artikelspezifische Buchungsgebühr';
$string['sch_bookingfee_error'] = 'Geben Sie eine Zahl größer oder gleich 0 ein oder lassen Sie das Feld leer.';
$string['sch_bookingfee_help'] = 'Buchungsgebühr, die beim Kauf dieses Artikels eingehoben wird. Leer lassen, um die globalen Buchungsgebühr-Einstellungen zu verwenden. 0 eingeben, um für diesen Artikel keine Buchungsgebühr zu verlangen. Hinweis: Ist die Buchungsgebühr auf „nur einmal pro Nutzer:in“ eingestellt, zahlen Nutzer:innen, die bereits eine Buchungsgebühr bezahlt haben, keine weitere.';
$string['sch_couponoptincodes'] = 'Opt-in Gutscheine';
$string['sch_couponoptoutcodes'] = 'Opt-out Gutscheine';
$string['sch_paymentaccountid'] = "Wechsle das Zahlungsanbieter-Konto";
$string['schistorysections'] = 'Buchungshistorie (Shopping Cart History) in Bereiche gliedern';
$string['schistorysections_desc'] = 'Mit dieser Einstellung können Sie die Buchungshistorie
(Shortcode [shoppingcarthistory]) aufräumen und in aufklappbare Bereiche trennen.
Wählen Sie hierzu einen Startmonat und ein Intervall aus. Beispiel:
Startmonat: März, Intervall: Halbjährlich => ... 03/2025-08/2025, 09/2025-02/2026 ...<br>
<span class="text-danger">Hinweis: Nach Aktivierung müssen Sie diese Seite <b>speichern und neu laden</b>,
um den Startmonat und das Intervall auswählen zu können.</span>';
$string['schistorysectionsinterval'] = 'Intervall';
$string['schistorysectionsintervalannually'] = 'Jährlich';
$string['schistorysectionsintervalmonthly'] = 'Monatlich';
$string['schistorysectionsintervalquarterly'] = 'Vierteljährlich';
$string['schistorysectionsintervalsemiannually'] = 'Halbjährlich';
$string['schistorysectionssortbybookingcoursestarttime'] = 'Sortierung abhängig vom Start der Buchungsoption';
$string['schistorysectionssortbybookingcoursestarttime_desc'] = 'Sie haben das Buchungsmodul (Booking) installiert.
Daher können Sie für die Sortierung anstatt dem Datum des Kaufs auch den Beginn der tatsächlichen Buchungsoption verwenden.
Das macht zum Beispiel dann Sinn, wenn Sie Ihre Kurse in Semestern organisiert haben.';
$string['schistorysectionsstartingmonth'] = 'Startmonat';
$string['schistoryshowcanceluntil'] = '"Stornierbar bis"-Datum anzeigen';
$string['schistoryshowcanceluntil_desc'] = 'Wenn aktiviert, wird das "Stornierbar bis"-Datum in der Buchungshistorie angezeigt.';
$string['schistoryshowserviceperiod'] = 'Serviceperiode anzeigen';
$string['schistoryshowserviceperiod_desc'] = 'Wenn aktiviert, wird die Serviceperiode in der Buchungshistorie angezeigt.';
$string['se'] = "Schweden";
$string['searchforitem'] = 'Suche...';
$string['selectuser'] = 'Wähle eine/n TeilnehmerIn aus...';
$string['selectuserfirst'] = 'Wähle zuerst eine Nutzerin.';
$string['sellerterms:open'] = 'Auf eigener Seite öffnen';
$string['sellerterms:read'] = 'AGB von {$a} lesen';
$string['sendpaymentbutton'] = 'Zur Bezahlung';
$string['serviceperiod'] = 'Serviceperiode';
$string['serviceperiodend'] = 'Ende der Serviceperiode';
$string['serviceperiodstart'] = 'Beginn der Serviceperiode';
$string['shopping_cart:canbuy'] = 'Kann kaufen';
$string['shopping_cart:cansearchusers'] = 'Kann andere NutzerInnen suchen';
$string['shopping_cart:canseecartnavitem'] = 'Kann Warenkorb-Navigationseinträge sehen';
$string['shopping_cart:canverifypayments'] = 'Kann Zahlungen verifizieren';
$string['shopping_cart:cashier'] = 'Ist berechtigt für die Kassa';
$string['shopping_cart:cashiermanualrebook'] = 'Kann Benutzer:innen manuell nachbuchen';
$string['shopping_cart:cashtransfer'] = 'Kann Bargeld von einer Kassa auf eine andere Kassa umbuchen';
$string['shopping_cart:changepaymentaccount'] = 'Kann den paymentaccount von Artikeln ändern';
$string['shopping_cart:editcoupons'] = 'Kann Gutscheine verwalten';
$string['shopping_cart:history'] = 'Verlauf (History) anzeigen';
$string['shoppingcarthistory'] = 'Alle bisherigen Käufe einer Person';
$string['shortcode_warning_invalid_securitytoken'] = 'Das Sicherheitstoken des Warenkorb-Shortcodes ist ungültig.';
$string['shortcode_warning_missing_securitytoken'] = 'Dieser Warenkorb-Shortcode benötigt einen securitytoken-Parameter.';
$string['shortcodeschistorysettings'] = 'Anzeige der Buchungshistorie (Shopping Cart History) anpassen';
$string['shortcodetoken'] = 'Sicherheitstoken für Shortcodes';
$string['shortcodetoken_desc'] = 'Sicherheitstoken für die einbettbaren Warenkorb-Shortcodes (cartbadge, cartcheckout). Standardmäßig wird ein zufälliges 8-stelliges Token erzeugt. Nur Shortcodes, die dasselbe Token im Parameter securitytoken übergeben, werden angezeigt.';
$string['showcart'] = 'Warenkorb anzeigen';
$string['showcartwithcount'] = 'Warenkorb anzeigen, {$a} Artikel';
$string['showdailysums'] = '&sum; Tageseinnahmen anzeigen';
$string['showdailysumscurrentcashier'] = '&sum; Tageseinnahmen der aktuell eingeloggten Kassier:in anzeigen';
$string['showdescription'] = 'Zeige Beschreibung';
$string['showdisabledcheckoutbutton'] = 'Inaktiven Checkout-Button anzeigen';
$string['showextrareceiptstousers'] = "Zeige Buchungsbestätigungen für Guthabenbuchungen in der Buchungsübersicht der Nutzer:innen";
$string['showorderid'] = 'Order-ID anzeigen...';
$string['showuseditems'] = "Zeige bereits gebuchte Artikel";
$string['showvatnrchecker'] = "Umsatzsteuer-ID (UID) verwenden";
$string['showvatnrcheckerdescription'] = "Aktiviert die Eingabe und Überprüfung einer Umsatzsteuer-ID (UID) vor dem Bezahlen.";
$string['showwhereactive'] = 'Anzeigen, wo der Gutschein verwendet werden kann';
$string['si'] = "Slowenien";
$string['sk'] = "Slowakei";
$string['startdate'] = 'Startdatum';
$string['startinvoicenumber'] = "Mit dieser Nummer beginnt der Rechnungskreislauf";
$string['startinvoicenumber_desc'] = "Sie können einen Prefix eingeben. Es muss allerdings auch eine Zahl enthalten sein";
$string['startinvoicingdate'] = 'Mit dem folgenden Datum beginnen Sie mit der Rechnungsstellung';
$string['startinvoicingdatedesc'] = 'Geben Sie einen Unix Timestamp für den Zeitpunkt ein, ab dem Sie Rechnungen generieren wollen.
 Kopieren Sie ihn von dort: https://www.unixtimestamp.com/';
$string['subscriptionpaymentfailed'] = 'Abo-Zahlung fehlgeschlagen';
$string['subscriptionpaymentfailed_desc'] = 'Der Zahlungsanbieter konnte {$a->amount} {$a->currency} für das Abo von Nutzer/in {$a->userid} (Kauf mit Identifier {$a->identifier}) nicht einziehen.';
$string['subscriptionrenewals:nogateway'] = 'Zahlungskonto {$a} hat kein aktiviertes Stripe-Gateway mit Secret Key.';
$string['subscriptionrenewals:registerfailed'] = 'Stripe hat den Webhook-Endpunkt nicht angelegt: {$a}';
$string['subscriptionrenewed'] = 'Abo-Zahlung eingezogen';
$string['subscriptionrenewed_desc'] = 'Der Zahlungsanbieter hat {$a->amount} {$a->currency} für das Abo von Nutzer/in {$a->userid} (Kauf mit Identifier {$a->identifier}) eingezogen.';
$string['success'] = 'Erfolgreich.';
$string['task:createinvoice'] = 'Erstelle Rechnung Task';
$string['task:createrenewalinvoice'] = 'Rechnung für eine Abo-Verlängerung erstellen';
$string['task:deleteguestuser'] = 'Lösche nicht umgewandelten Gast-Checkout-Benutzer Task';
$string['task:deleteitem'] = 'Lösche Artikel aus Einkaufswagen Task';
$string['taskprocessrefunds'] = 'Offene Erstattungen verarbeiten';
$string['taxcategories'] = 'Steuerkategorien und anwendbare Steuersätze';
$string['taxcategories_desc'] = 'Steuerkategorien und anwendbare Steuersätze (in %) pro User-Land.';
$string['taxcategories_examples_button'] = '(Beispiele)';
$string['taxcategories_invalid'] = 'Der eingegebene Text kann nicht als Steuerkategorien interpretiert werden!';
$string['taxcategorieslocation'] = 'Steuerkategorien für Leistungen vor Ort';
$string['taxcategorieslocation_desc'] = 'Kommagetrennte Steuerkategorien (z. B. <code>A,B</code>) für Kurse und Veranstaltungen vor Ort. Bei Anbietern mit eigenem Steuerprofil gilt immer der Steuersatz des Anbieterlands, auch bei Firmenkunden. Andere Websites sind nicht betroffen.';
$string['taxcategoriesonline'] = 'Steuerkategorien für Online-Leistungen';
$string['taxcategoriesonline_desc'] = 'Kommagetrennte Steuerkategorien (z. B. <code>E</code>) für elektronisch erbrachte Leistungen. Bei Anbietern mit eigenem Steuerprofil zahlen Privatkunden in der EU den Steuersatz ihres Landes (OSS); Firmen in einem anderen EU-Land erhalten Reverse Charge. Andere Websites sind nicht betroffen.';
$string['taxnote:reversecharge'] = 'Übergang der Steuerschuld auf den Leistungsempfänger (Reverse Charge).';
$string['taxsettings'] = 'Warenkorb Steuern';
$string['termsandconditions'] = "AGBs";
$string['termsandconditions:description'] = "Sie können hier z.B. ein PDF verlinken. Für Übersetzungen verwenden Sie die
 <a href='https://docs.moodle.org/402/de/Multi-language_content_filter' target='_blank'>Moodle Sprachfilter</a>.";
$string['testing:description'] = 'Hier können Sie Test-Items zum Warenkorb hinzufügen, um das Warenkorb-Plugin zu testen.';
$string['testing:item'] = 'Test-Item';
$string['testing:title'] = 'Warenkorb-Demo';
$string['timebetweenpayments'] = 'Zeit zwischen Zahlungen';
$string['timebetweenpayments_desc'] = 'Die Zeit zwischen Zahlungen, üblicherweise 30 Tage.';
$string['timecreated'] = 'Erstellt';
$string['timeleft'] = 'Verbleibende Zeit im Warenkorb';
$string['timemodified'] = 'Abgeschlossen';
$string['timesitem'] = ' x {$a}';
$string['titledailysums'] = 'Tageseinnahmen';
$string['titledailysums:all'] = 'Gesamteinnahmen';
$string['titledailysums:current'] = 'Aktuelle:r Kassier:in';
$string['titledailysums:total'] = 'Saldo';
$string['titledailysums:totalcash'] = 'Bar-Saldo';
$string['tocheckout'] = 'Zur Bezahlung';
$string['tocheckoutitem'] = 'Zur Bezahlung, {$a} ist im Warenkorb';
$string['token'] = 'Token';
$string['tokendesc'] = 'Geben Sie Ihr Authentifizierungstoken ein. Für ERPNExt benützen sie: &lt;api_key&gt;:&lt;api_secret&gt;';
$string['total'] = 'Gesamt:';
$string['total_gross'] = 'Gesamt Brutto:';
$string['total_net'] = 'Gesamt Netto:';
$string['uniqueidentifier'] = 'Eindeutige Buchungsid';
$string['uniqueidentifier_desc'] = 'Jede Buchung benötigt eine eindeutige id. Diese startet üblicherweise bei 1, kann aber auch höher gesetzt werden. Wenn sie z.b. auf 10000000 gesetzt wird, hat der erste Kauf die ID 10000001. Wenn das Feld gesetzt wird, wird ein Error geworfen, sobald die Anzahl der Stellen überschritten wird. Wird der Wert auf 1 gesetzt, sind nur neun Buchungen möglich.';
$string['unknown'] = ' - Zahlmethode unbekannt';
$string['usecredit'] = 'Verwende Guthaben:';
$string['useinstallments'] = "Ratenzahlungen aktivieren";
$string['user'] = 'Teilnehmerin...';
$string['useraddeditem'] = 'Nutzer/in mit der id {$a->userid} hat Aritkel {$a->itemid} {$a->component} für die Nutzer/in mit der id {$a->relateduserid} hinzugefügt';
$string['userboughtitem'] = 'Nutzer/in mit der id {$a->userid} hat Aritkel {$a->itemid} {$a->component} für die Nutzer/in mit der id {$a->relateduserid} gekauft';
$string['userdeleteditem'] = 'Nutzer/in mit der id {$a->userid} hat Aritkel {$a->itemid} {$a->component} für die Nutzer/in mit der id {$a->relateduserid} gelöscht';
$string['userduplicatepurchase'] = 'Nutzer/in mit der id {$a->userid} hat den Artikel {$a->itemid} {$a->component} aus Bestellung {$a->identifier} für die Nutzer/in mit der id {$a->relateduserid} bezahlt, die ihn bereits besitzt. Der Betrag wurde gutgeschrieben.';
$string['userid'] = 'Nutzer:in id';
$string['userinfocard'] = 'Zeige Nutzer:innen-Informationen';
$string['usermodified'] = 'Bearbeitet von';
$string['usernotboughtitem'] = 'Nutzer/in mit der id {$a->userid} konnte den Aritkel {$a->itemid} {$a->component} für die Nutzer/in mit der id {$a->relateduserid} nicht kaufen';
$string['usevatnr'] = "Umsatzsteuer-ID (UID) eingeben";
$string['vatnrcheckerheading'] = "Umsatzsteuer-ID (UID) überprüfen";
$string['vatnrcheckerheadingdescription'] = "Vor dem Zahlen kann eine Umsatzsteuer-ID (UID) eingegeben und überprüft werden";
$string['vatnrerrorfeedback'] = 'UID ist nicht gültig!';
$string['vatnrerrorownvatnr'] = 'Die UID des Seitenbetreibers kann nicht verwendet werden.';
$string['vatnrfeedbackmandatory'] = 'Die Angabe der UID ist verpflichtend!';
$string['vatnrfeedbackoptional'] = 'Die Angabe der UID ist optional';
$string['vatnrnoneufeedback'] = 'Außereuropäisch gewählt — es findet keine UID-Prüfung statt.';
$string['vatnrvalidationfeedback'] = 'Gültige UID erkannt';
$string['vatnrverificationinprogress'] = 'UID wird geprüft...';
$string['vatnumbervoluntarily'] = 'Ich habe eine gültige Umsatzsteuer-ID (UID).';
$string['verify'] = "UID prüfen";
$string['wronginputvalue'] = 'Die eingegebenen Werte sind ungültig.';
$string['xi'] = "Nordirland";
$string['youcancanceluntil'] = 'Sie können bis {$a} stornieren.';
$string['youcannotcancelanymore'] = 'Stornieren ist nicht möglich.';
$string['yourcart'] = 'Ihr Warenkorb';
