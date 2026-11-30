<?php
namespace Opencart\Catalog\Controller\Information;
/**
 * Class Prescription
 *
 * @package Opencart\Catalog\Controller\Information
 */
class Prescription extends \Opencart\System\Engine\Controller {
	/**
	 * Index
	 *
	 * @return ?\Opencart\System\Engine\Action
	 */
	public function index() {

		$this->load->language('information/prescription');

		$this->document->setTitle($this->language->get('heading_title'));
		$this->document->setDescription($this->language->get('meta_description'));
		
		$data['breadcrumbs'] = [];

		$data['breadcrumbs'][] = [
			'text' => $this->language->get('text_home'),
			'href' => $this->url->link('common/home', 'language=' . $this->config->get('config_language'))
		];

		$data['breadcrumbs'][] = [
			'text' => $this->language->get('heading_title'),
			'href' => $this->url->link('information/prescription', 'language=' . $this->config->get('config_language') )
		];

		$data['heading_title'] = $this->language->get('heading_title');

		$data['description'] = 'Prescription Medicines at Pharmacy Direct We offer a secure and convenient way to order prescription medicines online. Simply log in, upload your prescription, and our pharmacy team will take care of the rest. Fast processing, trusted care, and professional support-every step of the way.';

		$data['column_left'] = $this->load->controller('common/column_left');
		$data['column_right'] = $this->load->controller('common/column_right');
		$data['content_top'] = $this->load->controller('common/content_top');
		$data['content_bottom'] = $this->load->controller('common/content_bottom');
		$data['footer'] = $this->load->controller('common/footer');
		$data['header'] = $this->load->controller('common/header');

		$this->load->model('catalog/category');

		//static data, to be dynamic later
		$prescription_data = [
			[
				'title' => 'BROWSE',
				'subtitle' => 'Prescription Medications, Made Easy',
				'description' => 'View a range of prescription medications available online. Log in or create a patien profile to order securely and compliantly through Pharmacy Direct.',
				'image' => 'image/catalog/elements/information-prescription/browse.png',
				'link' => $this->url->link('product/category', 'language=' . $this->config->get('config_language') . '&path=71')
			],

			[
				'title' => 'PET SCRIPTS',
				'subtitle' => 'Prescription Medications for Your Pets',
				'description' => 'Keep your pet’s prescriptions organised and easy to manage. Log in to upload your vet script and access safe, pharmacist-checked medications for your pet.',
				'image' => 'image/catalog/elements/information-prescription/vet_scripts.png',
				'link' => $this->url->link('product/category', 'language=' . $this->config->get('config_language') . '&path=71_459')
			],

			[
				'title' => 'COMPOUNDING',
				'subtitle' => 'Personalised Medicines Made for You',
				'description' => 'Custom-made medications prepared to your practitioner’s exact requirements. Log in to order personalised formulas created to support your unique health needs.',
				'image' => 'image/catalog/elements/information-prescription/compounding.png',
				'link' => $this->url->link('product/category', 'language=' . $this->config->get('config_language') . '&path=71_548')
			],

			[
				'title' => 'QUIT SMOKING',
				'subtitle' => 'Smoking Cessation Products and Support',
				'description' => 'Access regulated nicotine vaping products and alternative therapy to support your quit smoking journey. A valid prescription or telehealth consultation is required.',
				'image' => 'image/catalog/elements/information-prescription/smoking_cessation.png',
				'link' => $this->url->link('product/category', 'language=' . $this->config->get('config_language') . '&path=' . $this->model_catalog_category->getSmokingCessationCategoryId())
			],

			[
				'title' => 'RESTRICTED CATEGORY',
				'subtitle' => 'Access Regulated Products',
				'description' => 'These products require documentation before being viewed or purchased. Log in to upload your prescription or approval letter for secure access.',
				'image' => 'image/catalog/elements/information-prescription/restricted_category.png',
				'link' => $this->url->link('product/category', 'language=' . $this->config->get('config_language') . '&path=549')
			]
			
		];

		foreach ($prescription_data as $key => $item) {
			if (!isset($item['image']) || !is_file(DIR_IMAGE . str_replace('image/', '', $item['image']))) {
				//if image is not set or not found, remove the item from the array
				unset($prescription_data[$key]);
			}
		}
		
		$prescription_data = array_values($prescription_data);
		
		$data['prescription_data'] = $prescription_data;

		$how_to_order_data = [
			[
				'title' => 'Step 1',
				'subtitle' => 'Login or create an account.',
				'description' => "To access prescriptions and regulated products, start by logging into your Pharmacy Direct account. If you're new, create an account with your basic details - this allows us to link your orders, verify your documents securely and provide updated throughout the process.",
				'image' => 'image/catalog/elements/information-prescription/how_to_order/step_1.png'
			],
			[
				'title' => 'Step 2',
				'subtitle' => 'Create a patient profile.',
				'description' => "Set up a patient profile so we know who the medication is for. Add the patient's name, date of birth, and relevant health information. This profile ensures prescriptions are matched correctly and processed safely every time you order.",
				'image' => 'image/catalog/elements/information-prescription/how_to_order/step_2.png'
			],
			[
				'title' => 'Step 3',
				'subtitle' => 'Browse our catalogue and order.',
				'description' => "Browse our huge range of lowest price prescription medications. Let us know if you have a preference for brand or you're happy to take the pharmacy brand in stock.",
				'image' => 'image/catalog/elements/information-prescription/how_to_order/step_3.png'
			],
			[
				'title' => 'Step 4',
				'subtitle' => 'Attach your eScript to your order, or email/post your paper prescription to the dispensary.',
				'description' => "After logging in and selecting your patient profile, simply add your items to cart and complete checkout.All orders need to be dispensed from a valid Australian prescription, before they can be despatched. You can add your e-script to the order or email your e-script or paper script to the dispensary at <span class='text-primary fw-bold'>thepharmacist@pharmacydirect.com.au</span>. If you have a paper script, we will need to receive it by mail before we can despatch your order, use our reply-paid address to send your paper script to us for free, no stamp required. Pharmacy Direct, Reply Paid 87026, MOLENDINAR, 4214. We will despatch your medications via express delivery with tracking provided for peace of mind. You will receive updates as your order is prepared and shippedYou'll receive updates as your order is prepared and shipped.",
				'image' => 'image/catalog/elements/information-prescription/how_to_order/step_4.png'
			],
		];

		foreach ($how_to_order_data as $key => $item) {
			if (!isset($item['image']) || !is_file(DIR_IMAGE . str_replace('image/', '', $item['image']))) {
				//if image is not set or not found, remove the item from the array
				unset($how_to_order_data[$key]);
			}
		}
		$how_to_order_data = array_values($how_to_order_data);
		$data['how_to_order_data'] = $how_to_order_data;

		$this->response->setOutput($this->load->view('information/prescription', $data));
	}
}
