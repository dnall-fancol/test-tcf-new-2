<?php
require_once('class.ProofSets.php');
require_once('class.ProofSetPageAnnotations.php');
require_once('class.Users.php');
require_once('../ProofReviewCenter/class.CardPanelSide.php');

class ProofRetouchingNotifier {
	protected $proofSetId;
	protected $proofSet;
	protected $retouchingAnnotations;

	public function __construct($proofSetId) {
		$this->proofSetId = $proofSetId;
	}

	public function requiresNotifiers() {
		if(count($this->getAnnotations())) {
			return true;
		}

		return false;
	}

	public function sendNotifiers() {
		$proofSet = $this->getProofSet();
		$usersT = new Users();
		$returnedBy = $usersT->fetchById($proofSet->checked_in_by);

		foreach($this->getAnnotations() as $vendorGroup) {
			$vendor = $vendorGroup['vendor'];
			$annotations = $vendorGroup['annotations'];

			$emailSubject = $vendor->company.' proof retouching annotations for '.$proofSet->file_name;

			$body = "<b>Proof set:</b> ".$proofSet->file_name.'<br/>';
			$body .= "<b>Vendor:</b> ".$vendor->company.'<br/>';
			$body .= "<b>Num annotations:</b> ".count($annotations).'<br/>';
			$body .= "<br/><br/><br/>";

			$body .= "<table><tbody>";
			$tdStyle = 'style="border: solid 1px black; padding: 5px 7px;"';

			foreach($annotations as $annotation) {
				$body .= '<tr>';

				$psp = $annotation->getPage();
				$cp = $psp->getCardPanel();
				$card = $cp->getCard();
				$cps = CardPanelSide::get_card_panel_side($cp->id, $psp->card_panel_side);

				$body .= '<td '.$tdStyle.'>'.$psp->topps_card_id.'-'.$psp->card_panel_code.'-'.$psp->card_panel_side.'</td>';
				$body .= '<td '.$tdStyle.'>'.$card->getCardNumber().'</td>';
				$body .= '<td '.$tdStyle.'>'.$cps->get_subject_for_printable_page().'</td>';
				$body .= '<td '.$tdStyle.'>'.date('m/d/y', strtotime($annotation->dt_added)).'</td>';
				$addedBy = $usersT->fetchById($annotation->updated_by);
				$body .= '<td '.$tdStyle.'>'.$addedBy->getFirstInitialLastName().'</td>';
				$body .= '<td '.$tdStyle.'>'.$annotation->getCategory()->name.'</td>';
				$body .= '<td '.$tdStyle.'>'.$annotation->annotation.'</td>';

				$body .= "</tr>";
			}

			$body .= "</tbody></table>";

			//$cc = 'krio@rex3.com';

			$headers = "From: " . 'noreply@rex3.com' . "\r\n";
			$headers .= "Reply-To: ". 'noreply@rex3.com' . "\r\n";
			//$headers .= "CC: ".$cc."\r\n";
			$headers .= "MIME-Version: 1.0\r\n";

			$headers .= "Content-Type: text/html; charset=ISO-8859-1\r\n";

			$message = '<html><body>';
			$message .= $body;
			$message .= '</body></html>';

			mail($returnedBy->email, $emailSubject, $message, $headers);
		}
	}

	protected function getProofSet() {
		if($this->proofSet) {
			return $this->proofSet;
		}

		$psT = new ProofSets();
		$this->proofSet = $psT->fetchById($this->proofSetId);
		return $this->proofSet;
	}

	protected function getAnnotations() {
		if($this->retouchingAnnotations) {
			return $this->retouchingAnnotations;
		}

		$pspaT = new ProofSetPageAnnotations();

		$sel = $pspaT->select()->setIntegrityCheck(false)
			->from(array('pspa' => 'proof_set_page_annotations'))
			->join(array('psp' => 'proof_set_pages'), 'psp.id = pspa.proof_set_page_id', array())
			->join(array('ven' => 'vendors'), 'pspa.retouch_vendor = ven.id', array())
			->where('psp.proof_set_id = ?', $this->proofSetId)
			->where('pspa.retouch_vendor IS NOT NULL')
			->where('ven.send_retouch_email = 1')
			->order(array('psp.topps_card_id'));

		$annotations = $pspaT->fetchAll($sel);
		$this->retouchingAnnotations = array();

		foreach($annotations as $annotation) {
			if(!isset($this->retouchingAnnotations[$annotation->retouch_vendor])) {
				$this->retouchingAnnotations[$annotation->retouch_vendor] = array(
					'vendor' => $annotation->getRetouchVendor(),
					'annotations' => array()
				);
			}

			$this->retouchingAnnotations[$annotation->retouch_vendor]['annotations'][] = $annotation;
		}

		return $this->retouchingAnnotations;
	}
}
