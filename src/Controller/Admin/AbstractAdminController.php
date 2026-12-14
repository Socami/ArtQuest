<?php

namespace App\Controller\Admin;

use Doctrine\ORM\EntityManagerInterface;
use Symfony\Bundle\FrameworkBundle\Controller\AbstractController;
use Symfony\Component\Form\FormInterface;
use Symfony\Component\HttpFoundation\Request;
use Symfony\Component\HttpFoundation\Response;
use Symfony\Component\Security\Http\Attribute\IsGranted;

/**
 * One page per entity: the list on the left, the form to add or edit on the right (see admin.html).
 */
#[IsGranted('ROLE_ADMIN')]
abstract class AbstractAdminController extends AbstractController
{
    public function __construct(
        protected readonly EntityManagerInterface $entityManager,
    ) {
    }

    /**
     * Key of the tab, as in the route names: "trophy" for app_admin_trophy_index.
     */
    abstract protected function getSection(): string;

    /**
     * @return list<object>
     */
    abstract protected function findAll(): array;

    /**
     * Renders the page, or saves the entity and redirects to the list when the form is valid.
     *
     * @param callable(object, FormInterface): void|null $beforeSave
     */
    protected function handleForm(Request $request, FormInterface $form, string $successMessage, ?callable $beforeSave = null): Response
    {
        $form->handleRequest($request);

        if ($form->isSubmitted() && $form->isValid()) {
            $entity = $form->getData();
            if (null !== $beforeSave) {
                $beforeSave($entity, $form);
            }
            $this->entityManager->persist($entity);
            $this->entityManager->flush();

            $this->addFlash('success', $successMessage.' « '.$entity.' ».');

            return $this->redirectToRoute('app_admin_'.$this->getSection().'_index');
        }

        $editing = null !== $this->entityManager->getUnitOfWork()->getSingleIdentifierValue($form->getData()) ? $form->getData() : null;

        return $this->render('admin/'.$this->getSection().'.html.twig', [
            'section' => $this->getSection(),
            'items' => $this->findAll(),
            'form' => $form,
            'editing' => $editing,
        ]);
    }

    /**
     * @param string             $successMessage for example "Médaille supprimée :", followed by the name
     * @param callable(): void|null $afterDelete
     */
    protected function deleteEntity(Request $request, object $entity, string $successMessage, ?callable $afterDelete = null): Response
    {
        if ($this->isCsrfTokenValid('admin-delete-'.$this->getSection().'-'.$this->entityManager->getUnitOfWork()->getSingleIdentifierValue($entity), $request->request->getString('_token'))) {
            $name = (string) $entity;
            $this->entityManager->remove($entity);
            $this->entityManager->flush();
            if (null !== $afterDelete) {
                $afterDelete();
            }
            $this->addFlash('success', $successMessage.' « '.$name.' ».');
        } else {
            $this->addFlash('error', 'Le formulaire a expiré, réessaie.');
        }

        return $this->redirectToRoute('app_admin_'.$this->getSection().'_index');
    }
}
