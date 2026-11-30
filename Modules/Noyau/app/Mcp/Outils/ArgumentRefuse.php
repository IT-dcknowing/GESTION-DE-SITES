<?php

namespace Modules\Noyau\Mcp\Outils;

use RuntimeException;

/** Un argument d'outil MCP qu'on ne peut pas lire (ville inconnue…) : son message part tel quel au client. */
final class ArgumentRefuse extends RuntimeException {}
