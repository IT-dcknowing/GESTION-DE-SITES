<?php

namespace Modules\Noyau\IA\Services;

/**
 * Un refus à dire à l'utilisateur dans l'écran (« écrivez un message », « une réponse est déjà en
 * cours ») — à la différence d'un 403 ou d'un 404, qui ne se rattrapent pas : ceux-là disent qu'on
 * a demandé ce qui n'est pas à soi.
 */
final class RefusDeLAssistant extends \RuntimeException {}
