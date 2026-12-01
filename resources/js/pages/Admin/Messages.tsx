import { adminLayout, PageTitle, Pagination } from "@/layouts/AdminLayout";
import { MessagesPanel } from "@/components/admin/MessagesPanel";
import type { ContactMessage, Paginated } from "@/types";

export default function Messages({ messages, canDelete }: { messages: Paginated<ContactMessage>; canDelete: boolean }) {
  return (
    <>
      <PageTitle title="Mensagens do site" />
      <MessagesPanel messages={messages.data} isAdmin={canDelete} />
      <Pagination links={messages.links} />
    </>
  );
}
Messages.layout = adminLayout;
