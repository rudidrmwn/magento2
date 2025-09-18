<?php
namespace Murada\PunchoutDemo\Controller\Session;

use Magento\Framework\App\Action\HttpPostActionInterface;
use Magento\Framework\Controller\Result\JsonFactory;
use Magento\Framework\App\RequestInterface;
use Magento\Framework\Stdlib\DateTime\DateTime;
use Magento\Framework\Encryption\EncryptorInterface;

class Index implements HttpPostActionInterface
{
    protected $resultJsonFactory;
    protected $request;
    protected $dateTime;
    protected $encryptor;

    public function __construct(
        JsonFactory $resultJsonFactory,
        RequestInterface $request,
        DateTime $dateTime,
        EncryptorInterface $encryptor
    ) {
        $this->resultJsonFactory = $resultJsonFactory;
        $this->request = $request;
        $this->dateTime = $dateTime;
        $this->encryptor = $encryptor;
    }

    public function execute()
    {
        $result = $this->resultJsonFactory->create();

        try {
            $rawBody = $this->request->getContent();

            if (empty($rawBody)) {
                return $result->setData([
                    'success' => false,
                    'message' => 'Empty request body'
                ])->setHttpResponseCode(400);
            }

            // Attempt to parse XML (simple validation)
            $xml = @simplexml_load_string($rawBody);
            if ($xml === false) {
                return $result->setData([
                    'success' => false,
                    'message' => 'Invalid XML format'
                ])->setHttpResponseCode(400);
            }

            // Example: extract BuyerCookie (if exists in cXML)
            $buyerCookie = '';
            if (isset($xml->Request->PunchOutSetupRequest->BuyerCookie)) {
                $buyerCookie = (string) $xml->Request->PunchOutSetupRequest->BuyerCookie;
            }

            // Generate session token (hash of time + buyerCookie)
            $timestamp = $this->dateTime->gmtTimestamp();
            $token = hash('sha256', $buyerCookie . $timestamp . uniqid('', true));

            return $result->setData([
                'success' => true,
                'message' => 'PunchOut session created',
                'buyer_cookie' => $buyerCookie,
                'session_token' => $token,
                'expires_in' => 3600 // seconds
            ]);
        } catch (\Throwable $e) {
            return $result->setData([
                'success' => false,
                'message' => 'Error processing request',
                'error'   => $e->getMessage()
            ])->setHttpResponseCode(500);
        }
    }
}