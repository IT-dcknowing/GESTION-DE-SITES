<?php

namespace Modules\Noyau\IA\Contrats;

use App\Models\User;

/**
 * Ce qu'un module doit dire pour avoir son chat — 26/11.
 *
 * Le moteur (`MoteurDeConversation`) et l'écran (`commun.assistant-ia`) sont communs ; chaque
 * module n'apporte que ceci : qui peut discuter, ce que l'IA sait de son rôle, ses outils et leur
 * exécution, et les analyses à suggérer au démarrage. Un agent est construit **pour un compte**
 * (`AgentsIA::pour`) : c'est de ce compte, et de lui seul, que tout se recalcule.
 *
 * **Une règle pour tout agent** : chaque outil recalcule le périmètre et les droits depuis le
 * compte, jamais depuis ses arguments — l'IA, et à travers elle un libellé importé qui lui
 * donnerait des consignes, n'a pas plus de droits que la personne qui parle.
 */
interface AgentIA
{
    public function compte(): User;

    /** La clé du module : `rapport`, `ecritures`, `assistant`. */
    public function module(): string;

    /** L'usage IA servi (affecté au Super admin) : `rapport`, `imputations`, `assistant`. */
    public function usage(): string;

    public function libelle(): string;

    /** Le droit de discuter — revérifié à chaque message et à chaque étape. */
    public function peutDiscuter(): bool;

    public function systeme(): string;

    /** @return list<array{name: string, description: string, parameters: array<string, mixed>}> */
    public function outils(): array;

    /**
     * Exécute un outil pour l'IA. `$contexte` : `discussion_id`, `message_id`.
     *
     * @param  array<string, mixed>  $arguments
     * @param  array<string, mixed>  $contexte
     */
    public function executer(string $nom, array $arguments, array $contexte = []): string;

    /** @return list<string> des demandes prêtes à envoyer, tirées du module et de ses données */
    public function suggestions(): array;

    /** Le libellé de progression d'un outil : « Lecture du chiffre d'affaires ». */
    public function libelleOutil(string $nom): string;
}
