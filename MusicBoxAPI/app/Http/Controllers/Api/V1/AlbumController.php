<?php

namespace App\Http\Controllers\Api\V1;

use App\Http\Controllers\Controller;
use App\Models\Album;
use Illuminate\Http\Request;
use App\Http\Resources\Api\V1\AlbumResource;
use App\Http\Resources\Api\V1\SongResource;

/**
 * @OA\Tag(
 * name="Albums",
 * description="Endpoints pour la gestion des albums"
 * )
 */
class AlbumController extends Controller
{
    /**
     * @OA\Get(
     * path="/api/v1/albums",
     * operationId="getAlbumsList",
     * tags={"Albums"},
     * summary="Lister les albums",
     * description="Retourne une liste paginée d'albums avec option de filtre par année.",
     * @OA\Parameter(
     * name="annee",
     * in="query",
     * description="Filtrer par année de sortie.",
     * required=false,
     * @OA\Schema(type="integer")
     * ),
     * @OA\Response(
     * response=200,
     * description="Opération réussie",
     * @OA\JsonContent(type="object")
     * )
     * )
     */
    public function index(Request $request)
    {
        $query = Album::query();

        if ($request->has('annee')) {
            $query->where('annee', $request->input('annee'));
        }

        return AlbumResource::collection($query->paginate(10));
    }

    /**
     * @OA\Post(
     * path="/api/v1/albums",
     * operationId="storeAlbum",
     * tags={"Albums"},
     * summary="Créer un nouvel album",
     * description="Crée un nouvel album et retourne ses données.",
     * @OA\RequestBody(
     * required=true,
     * @OA\JsonContent(
     * required={"titre", "annee", "artiste_id"},
     * @OA\Property(property="titre", type="string", example="Bad"),
     * @OA\Property(property="annee", type="integer", example="1987"),
     * @OA\Property(property="artiste_id", type="integer", example="1", description="ID de l'artiste existant")
     * )
     * ),
     * @OA\Response(
     * response=201,
     * description="Album créé avec succès",
     * @OA\JsonContent(type="object")
     * )
     * )
     */
    public function store(Request $request)
    {
        $validated = $request->validate([
            'titre' => 'required|string|max:255',
            'annee' => 'required|integer|digits:4',
            'artiste_id' => 'required|exists:artists,id',
        ]);

        $album = Album::create($validated);

        return new AlbumResource($album);
    }

    /**
     * @OA\Get(
     * path="/api/v1/albums/{id}",
     * operationId="getAlbumById",
     * tags={"Albums"},
     * summary="Afficher un album",
     * description="Retourne les informations d'un album spécifique, y compris ses chansons (Eager Loading).",
     * @OA\Parameter(
     * name="id",
     * description="ID de l'album",
     * required=true,
     * in="path",
     * @OA\Schema(type="integer")
     * ),
     * @OA\Response(
     * response=200,
     * description="Opération réussie",
     * @OA\JsonContent(type="object")
     * )
     * )
     */
    public function show(Album $album)
    {
        $album->load('songs');
        return new AlbumResource($album);
    }

    /**
     * @OA\Put(
     * path="/api/v1/albums/{id}",
     * operationId="updateAlbum",
     * tags={"Albums"},
     * summary="Mettre à jour un album",
     * description="Met à jour un album existant et retourne ses nouvelles données.",
     * @OA\Parameter(
     * name="id",
     * description="ID de l'album",
     * required=true,
     * in="path",
     * @OA\Schema(type="integer")
     * ),
     * @OA\RequestBody(
     * required=true,
     * @OA\JsonContent(
     * @OA\Property(property="titre", type="string", example="Dangerous", nullable=true),
     * @OA\Property(property="annee", type="integer", example="1991", nullable=true),
     * @OA\Property(property="artiste_id", type="integer", example="1", nullable=true, description="ID de l'artiste existant")
     * )
     * ),
     * @OA\Response(
     * response=200,
     * description="Opération réussie",
     * @OA\JsonContent(type="object")
     * )
     * )
     */
    public function update(Request $request, Album $album)
    {
        $validated = $request->validate([
            'titre' => 'sometimes|required|string|max:255',
            'annee' => 'sometimes|required|integer|digits:4',
            'artiste_id' => 'sometimes|required|exists:artists,id',
        ]);

        $album->update($validated);

        return new AlbumResource($album);
    }

    /**
     * @OA\Delete(
     * path="/api/v1/albums/{id}",
     * operationId="deleteAlbum",
     * tags={"Albums"},
     * summary="Supprimer un album",
     * description="Supprime un album de la base de données.",
     * @OA\Parameter(
     * name="id",
     * description="ID de l'album",
     * required=true,
     * in="path",
     * @OA\Schema(type="integer")
     * ),
     * @OA\Response(
     * response=204,
     * description="Opération réussie (pas de contenu)"
     * )
     * )
     */
    public function destroy(Album $album)
    {
        $album->delete();

        return response()->noContent();
    }

    /**
     * @OA\Get(
     * path="/api/v1/albums/{id}/songs",
     * operationId="getAlbumSongs",
     * tags={"Albums"},
     * summary="Lister les chansons d'un album",
     * description="Retourne la liste paginée des chansons pour un album spécifique.",
     * @OA\Parameter(
     * name="id",
     * description="ID de l'album",
     * required=true,
     * in="path",
     * @OA\Schema(type="integer")
     * ),
     * @OA\Response(
     * response=200,
     * description="Opération réussie",
     * @OA\JsonContent(type="object")
     * )
     * )
     */
    public function songs(Album $album)
    {
        return SongResource::collection($album->songs()->paginate(10));
    }
}