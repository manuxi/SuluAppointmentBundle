<?php

declare(strict_types=1);

namespace Manuxi\SuluAppointmentBundle\Controller\Admin;

use Symfony\Component\HttpFoundation\Request;
use Symfony\Component\HttpKernel\Exception\BadRequestHttpException;

/**
 * Shared request helpers for the admin API controllers.
 */
trait JsonRequestTrait
{
    /**
     * Decodes the request body as a JSON object.
     *
     * @return array<string|int, mixed>
     *
     * @throws BadRequestHttpException if the body is empty, not valid JSON or not a JSON object/array
     */
    private function decodeJsonBody(Request $request): array
    {
        $content = $request->getContent();

        if (trim($content) === '') {
            throw new BadRequestHttpException('Request body must not be empty.');
        }

        try {
            $data = json_decode($content, true, 512, \JSON_THROW_ON_ERROR);
        } catch (\JsonException $e) {
            throw new BadRequestHttpException('Request body is not valid JSON.', $e);
        }

        if (!is_array($data)) {
            throw new BadRequestHttpException('Request body must be a JSON object.');
        }

        return $data;
    }

    /**
     * Rejects date fields that are set but cannot be parsed, instead of silently storing NULL.
     * Empty values ('', null, 'null', 'undefined') stay allowed and clear the field.
     *
     * @param array<string|int, mixed> $data
     * @param string[] $fields
     *
     * @throws BadRequestHttpException
     */
    private function assertValidDateFields(array $data, array $fields): void
    {
        foreach ($fields as $field) {
            if (!array_key_exists($field, $data)) {
                continue;
            }

            $value = $data[$field];
            if ($value === null || $value === '' || $value === 'null' || $value === 'undefined') {
                continue;
            }

            if (is_array($value)) {
                if (!isset($value['date']) || !is_string($value['date'])) {
                    throw new BadRequestHttpException(sprintf('Invalid date value for "%s".', $field));
                }
                $value = isset($value['time']) && is_string($value['time'])
                    ? explode('T', $value['date'])[0] . ' ' . $value['time']
                    : $value['date'];
            }

            if (!is_string($value)) {
                throw new BadRequestHttpException(sprintf('Invalid date value for "%s".', $field));
            }

            try {
                new \DateTime($value);
            } catch (\Exception $e) {
                throw new BadRequestHttpException(sprintf('Invalid date value for "%s".', $field), $e);
            }
        }
    }
}
