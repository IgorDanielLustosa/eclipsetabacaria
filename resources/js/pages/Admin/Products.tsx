import { adminLayout, PageTitle } from "@/layouts/AdminLayout";
import { ProductsPanel } from "@/components/admin/ProductsPanel";
import { CategoriesPanel } from "@/components/admin/CategoriesPanel";
import type { AdminProduct, Category } from "@/types";

type Abilities = { create: boolean; update: boolean; delete: boolean };

export default function Products({ products, categories, abilities }: { products: AdminProduct[]; categories: Category[]; abilities: Abilities }) {
  return (
    <>
      <PageTitle title="Produtos e categorias" />
      <ProductsPanel products={products} cats={categories} abilities={abilities} />
      {(abilities.create || abilities.update) && <CategoriesPanel cats={categories} />}
    </>
  );
}
Products.layout = adminLayout;
