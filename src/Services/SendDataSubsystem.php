<?php

declare(strict_types=1);

namespace professionalweb\IntegrationHub\SendData\Services;

use Log;
use Throwable;
use Exception;
use professionalweb\IntegrationHub\SendData\Models\SendDataOptions;
use professionalweb\IntegrationHub\SendData\Traits\UseSendDataService;
use professionalweb\IntegrationHub\SendData\Interfaces\SendDataService;
use professionalweb\IntegrationHub\IntegrationHubCommon\Interfaces\EventData;
use professionalweb\IntegrationHub\IntegrationHubCommon\Traits\HasProcessOptions;
use professionalweb\IntegrationHub\IntegrationHubCommon\Interfaces\Models\SubsystemOptions;
use professionalweb\IntegrationHub\SendData\Interfaces\SendDataSubsystem as ISendDataSubsystem;

/**
 * Subsystem to send data
 * @package professionalweb\IntegrationHub\SendData\Services
 */
class SendDataSubsystem implements ISendDataSubsystem
{
    use HasProcessOptions, UseSendDataService;

    public function __construct(SendDataService $sendDataService)
    {
        $this->setSendDataService($sendDataService);
    }

    /**
     * Get available options
     */
    public function getAvailableOptions(): SubsystemOptions
    {
        return new SendDataOptions();
    }

    /**
     * Process event data
     *
     * @throws Exception
     */
    public function process(EventData $eventData): EventData
    {
        $options = $this->getProcessOptions()->getOptions();
        if (filled($options['connection_id'] ?? null)) {
            $result = app(ConnectedRequest::class)->send($options, $this->getProcessOptions()->owner_id ?? null, $eventData->getData());

            return $eventData->setData($result);
        }
        if (!isset($options['url'], $options['method'])) {
            throw new Exception('URL and method required');
        }
        try {
            $data = [
                'response' => $this->getSendDataService()->sendData($options['method'], $options['url'], $eventData->getData(), $options['json'] ?? false, $options['headers'] ?? []),
            ];
        } catch (Throwable $ex) {
            Log::error($ex);
            $data = [];
        }

        return $eventData->setData($data);
    }
}
