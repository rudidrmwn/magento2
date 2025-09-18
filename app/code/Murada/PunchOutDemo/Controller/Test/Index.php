<?php
namespace Murada\PunchoutDemo\Controller\Test;

use Magento\Framework\App\Action\HttpGetActionInterface;
use Magento\Framework\Controller\Result\JsonFactory;

class Index implements HttpGetActionInterface
{
    protected $resultJsonFactory;

    public function __construct(JsonFactory $resultJsonFactory)
    {
        $this->resultJsonFactory = $resultJsonFactory;
    }

    public function execute()
    {
        $result = $this->resultJsonFactory->create();
        return $result->setData([
            'success' => true,
            'message' => 'Hello from Punchout Demo!',
            'module'  => 'Murada_PunchoutDemo'
        ]);
    }
}
